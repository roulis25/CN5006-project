/**
 * main.js
 * ----------
 * Handles the burger menu:
 * - toggle menu open/close
 * - close when clicking a link
 * - close when clicking outside
 * - close with ESC key
 */
document.addEventListener("DOMContentLoaded", () => {
  const burger = document.getElementById("burger");
  const nav = document.getElementById("nav");
  if (!burger || !nav) return;

  const close = () => {
    nav.classList.remove("open");
    burger.setAttribute("aria-expanded", "false");
  };

  burger.addEventListener("click", () => {
    const isOpen = nav.classList.toggle("open");
    burger.setAttribute("aria-expanded", String(isOpen));
  });

  // close when clicking a link
  nav.querySelectorAll("a").forEach(a => a.addEventListener("click", close));

  // close when clicking outside
  document.addEventListener("click", (e) => {
    const clickedInside = nav.contains(e.target) || burger.contains(e.target);
    if (!clickedInside) close();
  });

  // close on ESC
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") close();
  });
});
// =========================
// UI Enhancements (Student)
// - Confirm enroll/unenroll
// - Toggle: show all vs only enrolled
// - Highlight overdue due_date
// =========================

document.addEventListener("DOMContentLoaded", () => {
  // 1) Confirm enroll/unenroll
  document.querySelectorAll("[data-confirm]").forEach((el) => {
    el.addEventListener("click", (e) => {
      const msg = el.getAttribute("data-confirm") || "Are you sure?";
      if (!confirm(msg)) e.preventDefault();
    });
  });

  // 2) Toggle filter: show only enrolled courses
  const toggle = document.querySelector("#onlyEnrolled");
  const table = document.querySelector("table#coursesTable");
  if (toggle && table) {
    toggle.addEventListener("change", () => {
      const enrolledOnly = toggle.checked;

      table.querySelectorAll("tbody tr").forEach((tr) => {
        const enrolled = tr.getAttribute("data-enrolled") === "1";
        tr.style.display = (enrolledOnly && !enrolled) ? "none" : "";
      });
    });
  }

  // 3) Due date highlight in assignments table
  const assignmentsTable = document.querySelector("table#assignmentsTable");
  if (assignmentsTable) {
    const today = new Date();
    today.setHours(0, 0, 0, 0);

    assignmentsTable.querySelectorAll("tbody tr").forEach((tr) => {
      const due = tr.getAttribute("data-due"); // YYYY-MM-DD or empty
      const submitted = tr.getAttribute("data-submitted") === "1";

      const badgeCell = tr.querySelector("[data-due-badge]");
      if (!badgeCell) return;

      if (!due) {
        badgeCell.innerHTML = `<span class="badge">-</span>`;
        return;
      }

      const dueDate = new Date(due + "T00:00:00");
      const isOverdue = dueDate < today && !submitted;

      if (isOverdue) {
        badgeCell.innerHTML = `<span class="badge overdue">Overdue</span> <span class="muted">${due}</span>`;
      } else {
        badgeCell.innerHTML = `<span class="badge due">Due</span> <span class="muted">${due}</span>`;
      }
    });
  }
});
