"use strict";

(() => {
  const effects = {
    "time-machine": { name: "AI Time Machine", line: "A glimpse of another lifetime.", number: "01", image: "time-machine.webp", alt: "A younger and older version of the same woman facing each other in a sunlit city." },
    "outfit-swap": { name: "Outfit Swap", line: "Same you. A whole new look.", number: "02", image: "outfit-swap.webp", alt: "The same woman transformed from casual clothes to a gold evening dress." },
  };
  const ids = Object.keys(effects);
  const tabs = [...document.querySelectorAll('[role="tab"]')];
  const dialog = document.getElementById("image-dialog");
  const dialogImage = document.getElementById("dialog-image");
  let activeId = "time-machine";
  let returnFocus = null;

  function selectEffect(id, focusTab = false) {
    if (!effects[id]) return;
    activeId = id;
    tabs.forEach((tab) => {
      const selected = tab.dataset.effect === id;
      tab.setAttribute("aria-selected", String(selected));
      tab.tabIndex = selected ? 0 : -1;
      document.getElementById(tab.getAttribute("aria-controls")).hidden = !selected;
      if (selected && focusTab) tab.focus();
    });
    document.getElementById("caption-label").textContent = effects[id].name.toUpperCase();
    document.getElementById("caption-line").textContent = effects[id].line;
    document.getElementById("effect-number").textContent = effects[id].number;
  }

  function step(direction, focusTab = false) {
    const index = ids.indexOf(activeId);
    selectEffect(ids[(index + direction + ids.length) % ids.length], focusTab);
  }

  function openArtwork(id) {
    if (!effects[id]) return;
    returnFocus = document.activeElement;
    document.getElementById("dialog-title").textContent = effects[id].name;
    dialogImage.src = `assets/${effects[id].image}`;
    dialogImage.alt = effects[id].alt;
    document.body.classList.add("dialog-open");
    dialog.showModal();
  }

  tabs.forEach((tab) => {
    tab.addEventListener("click", () => selectEffect(tab.dataset.effect));
    tab.addEventListener("keydown", (event) => {
      if (["ArrowLeft", "ArrowRight", "Home", "End"].includes(event.key)) {
        event.preventDefault();
        if (event.key === "Home") selectEffect(ids[0], true);
        else if (event.key === "End") selectEffect(ids[ids.length - 1], true);
        else step(event.key === "ArrowRight" ? 1 : -1, true);
      }
    });
  });
  document.querySelectorAll("[data-step]").forEach((button) => button.addEventListener("click", () => step(Number(button.dataset.step))));
  document.querySelectorAll("[data-open]").forEach((button) => button.addEventListener("click", () => openArtwork(button.dataset.open)));
  document.querySelectorAll("[data-select]").forEach((button) => button.addEventListener("click", () => {
    selectEffect(button.dataset.select);
    document.getElementById("effects").scrollIntoView({ behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "instant" : "smooth" });
  }));
  document.getElementById("view-artwork").addEventListener("click", () => openArtwork(activeId));
  document.getElementById("close-dialog").addEventListener("click", () => dialog.close());
  dialog.addEventListener("click", (event) => {
    const bounds = dialog.getBoundingClientRect();
    if (event.target === dialog && (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom)) dialog.close();
  });
  dialog.addEventListener("close", () => {
    document.body.classList.remove("dialog-open");
    returnFocus?.focus();
  });
})();
