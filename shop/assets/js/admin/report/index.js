// JavaScript for report page
document.addEventListener("DOMContentLoaded", function () {
  // Date validation
  const startDateInput = document.querySelector('input[name="start_date"]');
  const endDateInput = document.querySelector('input[name="end_date"]');

  if (startDateInput && endDateInput) {
    // Make sure end date is not before start date
    endDateInput.addEventListener("change", function () {
      if (this.value < startDateInput.value) {
        alert("Tanggal akhir tidak boleh sebelum tanggal awal!");
        this.value = startDateInput.value;
      }
    });

    startDateInput.addEventListener("change", function () {
      if (this.value > endDateInput.value) {
        endDateInput.value = this.value;
      }
    });
  }

  // Highlight current date range in filter
  const currentParams = new URLSearchParams(window.location.search);
  if (currentParams.has("start_date") && currentParams.has("end_date")) {
    const filterBtn = document.querySelector(".filter-btn");
    if (filterBtn) {
      filterBtn.style.backgroundColor = "#2196f3";
    }
  }
});
