#!/usr/bin/env python3
"""Encrypt a private PHP upload locally and decrypt it only on the destination."""
import base64
import hashlib
import hmac
import json
import os
from pathlib import Path
import subprocess
import sys


def run_openssl(arguments, data, password=None):
    read_fd = None
    try:
        options = {}
        if password is not None:
            read_fd, write_fd = os.pipe()
            with os.fdopen(write_fd, 'wb') as stream:
                stream.write(password.hex().encode() + b'\n')
            arguments = [*arguments, '-pass', f'fd:{read_fd}']
            options['pass_fds'] = (read_fd,)
        return subprocess.run(['openssl', *arguments], input=data, stdout=subprocess.PIPE,
                              stderr=subprocess.PIPE, check=True, **options).stdout
    finally:
        if read_fd is not None:
            os.close(read_fd)


def wrap_options(key_path, decrypt=False):
    return ['pkeyutl', '-decrypt' if decrypt else '-encrypt',
            *([] if decrypt else ['-pubin']), '-inkey', str(key_path),
            '-pkeyopt', 'rsa_padding_mode:oaep', '-pkeyopt', 'rsa_oaep_md:sha256',
            '-pkeyopt', 'rsa_mgf1_md:sha256']


def authenticated_bytes(digest, ciphertext):
    return b'viberai-private-homepage-v1\0' + bytes.fromhex(digest) + ciphertext


def main():
    mode, key_path, source_path, output_path = sys.argv[1:]
    if mode == 'encrypt':
        plaintext = Path(source_path).read_bytes()
        key = os.urandom(64)
        # Each package has a fresh random 256-bit password. Using no salt avoids
        # OpenSSL-version differences in the enc salt header across the two hosts.
        ciphertext = run_openssl(['enc', '-aes-256-cbc', '-pbkdf2', '-iter', '200000', '-md', 'sha256', '-nosalt'], plaintext, key[:32])
        digest = hashlib.sha256(plaintext).hexdigest()
        package = {
            'version': 1,
            'sha256': digest,
            'wrapped_key': base64.b64encode(run_openssl(wrap_options(key_path), key)).decode(),
            'ciphertext': base64.b64encode(ciphertext).decode(),
            'mac': hmac.new(key[32:], authenticated_bytes(digest, ciphertext), hashlib.sha256).hexdigest(),
        }
        Path(output_path).write_text(json.dumps(package, indent=2) + '\n')
        print('Encrypted private homepage package created.')
    elif mode == 'decrypt':
        package = json.loads(Path(source_path).read_text())
        if package['version'] != 1:
            raise ValueError('Unsupported homepage package.')
        key = run_openssl(wrap_options(key_path, True), base64.b64decode(package['wrapped_key'], validate=True))
        if len(key) != 64:
            raise ValueError('Invalid homepage key.')
        ciphertext = base64.b64decode(package['ciphertext'], validate=True)
        expected = hmac.new(key[32:], authenticated_bytes(package['sha256'], ciphertext), hashlib.sha256).hexdigest()
        if not hmac.compare_digest(expected, package['mac']):
            raise ValueError('Homepage package authentication failed.')
        plaintext = run_openssl(['enc', '-d', '-aes-256-cbc', '-pbkdf2', '-iter', '200000', '-md', 'sha256', '-nosalt'], ciphertext, key[:32])
        if not hmac.compare_digest(hashlib.sha256(plaintext).hexdigest(), package['sha256']):
            raise ValueError('Homepage checksum mismatch.')
        destination = Path(output_path)
        destination.write_bytes(plaintext)
        destination.chmod(0o644)
        print('Private homepage decrypted and checksum verified.')
    else:
        raise ValueError('Expected encrypt or decrypt.')


if __name__ == '__main__':
    main()
