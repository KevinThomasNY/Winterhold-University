// Side menu on phones: the button opens it; a click outside or Escape closes it.
const menu = document.getElementById("side-menu");
const menuButton = document.querySelector(".menu-button");

function showMenu(open) {
  menu.classList.toggle("open", open);
  menuButton.classList.toggle("active", open);
  menuButton.setAttribute("aria-expanded", open);
}

menuButton.addEventListener("click", () => showMenu(!menu.classList.contains("open")));
document.addEventListener("click", (event) => {
  if (!menu.contains(event.target) && !menuButton.contains(event.target)) showMenu(false);
});
document.addEventListener("keydown", (event) => {
  if (event.key === "Escape") showMenu(false);
});

// Sortable tables. The table gets its own box, so it can scroll sideways.
if (window.jQuery && jQuery.fn.DataTable) {
  jQuery(".sortable-table").DataTable({ dom: 'lf<"table-scroll"t>ip' });
}
