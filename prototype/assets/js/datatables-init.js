/**
 * File: assets/js/datatables-init.js
 * Project: CN5006 CW2 Prototype
 * Purpose:
 *   - Automatically initialize DataTables on tables with class="datatable".
 * Notes:
 *   - Adds search/sort/paging for a consistent UI.
 *   - Works after DataTables library is loaded (in footer.php).
 */

document.addEventListener("DOMContentLoaded", () => {
  if (typeof DataTable === "undefined") return;

  document.querySelectorAll("table.datatable").forEach((table) => {
    // Avoid double init
    if (table.dataset.dtInit === "1") return;
    table.dataset.dtInit = "1";

    new DataTable(table, {
      pageLength: 8,
      lengthMenu: [8, 15, 25, 50],
      responsive: false, // keeps your layout predictable
    });
  });
});

document.addEventListener("DOMContentLoaded", () => {
  const toggle = document.querySelector("#onlyEnrolled");
  const tableEl = document.querySelector("table#coursesTable");

  if (!toggle || !tableEl) return;

  // Αν ΔΕΝ έχει φορτωθεί DataTables/jQuery, πέφτουμε πίσω στο απλό hide (fallback)
  const hasDataTables = window.jQuery && jQuery.fn && jQuery.fn.dataTable;

  if (!hasDataTables) {
    toggle.addEventListener("change", () => {
      const enrolledOnly = toggle.checked;
      tableEl.querySelectorAll("tbody tr").forEach((tr) => {
        const enrolled = tr.getAttribute("data-enrolled") === "1";
        tr.style.display = (enrolledOnly && !enrolled) ? "none" : "";
      });
    });
    return;
  }

  // Πάρε το DataTable instance (αν υπάρχει ήδη)
  const dt = jQuery(tableEl).DataTable();

  // Custom filter: αν toggle ON, κρατάμε μόνο rows με data-enrolled="1"
  jQuery.fn.dataTable.ext.search.push(function (settings, data, dataIndex) {
    if (settings.nTable !== tableEl) return true; // μόνο για αυτό το table
    if (!toggle.checked) return true;

    const rowNode = dt.row(dataIndex).node();
    if (!rowNode) return true;

    return rowNode.getAttribute("data-enrolled") === "1";
  });

  // Redraw όταν αλλάζει το toggle
  toggle.addEventListener("change", () => {
    dt.draw();
  });
});

