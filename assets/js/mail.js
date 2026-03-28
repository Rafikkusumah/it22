// Main JavaScript untuk IT Asset Management System
// Enhanced functionality dan responsivitas

document.addEventListener("DOMContentLoaded", function () {
  // Initialize tooltips
  var tooltipTriggerList = [].slice.call(
    document.querySelectorAll('[data-bs-toggle="tooltip"]')
  );
  var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
    return new bootstrap.Tooltip(tooltipTriggerEl);
  });

  // Enhanced DataTables initialization
  if ($.fn.DataTable) {
    $(".table").each(function () {
      if (!$.fn.DataTable.isDataTable(this)) {
        $(this).DataTable({
          responsive: true,
          pageLength: 25,
          lengthMenu: [
            [10, 25, 50, 100, -1],
            [10, 25, 50, 100, "All"],
          ],
          order: [[0, "asc"]],
          language: {
            search: "Cari:",
            lengthMenu: "Tampilkan _MENU_ data per halaman",
            info: "Menampilkan _START_ sampai _END_ dari _TOTAL_ data",
            infoEmpty: "Menampilkan 0 sampai 0 dari 0 data",
            infoFiltered: "(difilter dari _MAX_ total data)",
            paginate: {
              first: "Pertama",
              last: "Terakhir",
              next: "Selanjutnya",
              previous: "Sebelumnya",
            },
            emptyTable: "Tidak ada data tersedia",
            zeroRecords: "Tidak ditemukan data yang sesuai",
          },
          dom:
            '<"row"<"col-sm-12 col-md-6"l><"col-sm-12 col-md-6"f>>' +
            '<"row"<"col-sm-12"tr>>' +
            '<"row"<"col-sm-12 col-md-5"i><"col-sm-12 col-md-7"p>>',
          drawCallback: function () {
            // Add fade-in animation to new rows
            $(this.api().table().body()).find("tr").addClass("fade-in");
          },
        });
      }
    });
  }

  // Enhanced form validation
  const forms = document.querySelectorAll(".needs-validation");
  Array.prototype.slice.call(forms).forEach(function (form) {
    form.addEventListener(
      "submit",
      function (event) {
        if (!form.checkValidity()) {
          event.preventDefault();
          event.stopPropagation();

          // Focus on first invalid field
          const firstInvalidField = form.querySelector(":invalid");
          if (firstInvalidField) {
            firstInvalidField.focus();
            firstInvalidField.scrollIntoView({
              behavior: "smooth",
              block: "center",
            });
          }
        }
        form.classList.add("was-validated");
      },
      false
    );
  });

  // Auto-hide alerts after 5 seconds
  setTimeout(function () {
    $(".alert").fadeOut("slow");
  }, 5000);

  // Enhanced mobile menu
  const navbarToggler = document.querySelector(".navbar-toggler");
  const navbarCollapse = document.querySelector(".navbar-collapse");

  if (navbarToggler && navbarCollapse) {
    navbarToggler.addEventListener("click", function () {
      navbarCollapse.classList.toggle("show");
    });

    // Close mobile menu when clicking outside
    document.addEventListener("click", function (event) {
      if (
        !navbarToggler.contains(event.target) &&
        !navbarCollapse.contains(event.target)
      ) {
        navbarCollapse.classList.remove("show");
      }
    });
  }

  // Enhanced modal functionality
  const modals = document.querySelectorAll(".modal");
  modals.forEach(function (modal) {
    modal.addEventListener("shown.bs.modal", function () {
      // Focus on first input when modal opens
      const firstInput = modal.querySelector("input, select, textarea");
      if (firstInput) {
        firstInput.focus();
      }
    });

    modal.addEventListener("hidden.bs.modal", function () {
      // Clear form validation states when modal closes
      const form = modal.querySelector("form");
      if (form) {
        form.classList.remove("was-validated");
        form.reset();
      }
    });
  });

  // Loading states for buttons
  function showButtonLoading(button) {
    const originalText = button.innerHTML;
    button.innerHTML = '<span class="loading"></span> Loading...';
    button.disabled = true;
    button.dataset.originalText = originalText;
  }

  function hideButtonLoading(button) {
    if (button.dataset.originalText) {
      button.innerHTML = button.dataset.originalText;
      button.disabled = false;
      delete button.dataset.originalText;
    }
  }

  // Add loading state to form submissions
  const submitButtons = document.querySelectorAll('button[type="submit"]');
  submitButtons.forEach(function (button) {
    button.addEventListener("click", function (event) {
      const form = button.closest("form");
      if (form && form.checkValidity()) {
        showButtonLoading(button);

        // Hide loading after 10 seconds as fallback
        setTimeout(function () {
          hideButtonLoading(button);
        }, 10000);
      }
    });
  });

  // Enhanced search functionality
  function enhanceSearch() {
    const searchInput = document.querySelector(".dataTables_filter input");
    if (searchInput) {
      searchInput.setAttribute("placeholder", "Cari asset, kode, atau tipe...");
      searchInput.classList.add("form-control");
    }
  }

  // Call enhance search after DataTables initialization
  setTimeout(enhanceSearch, 100);

  // Smooth scrolling for anchor links
  document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
    anchor.addEventListener("click", function (e) {
      e.preventDefault();
      const target = document.querySelector(this.getAttribute("href"));
      if (target) {
        target.scrollIntoView({
          behavior: "smooth",
          block: "start",
        });
      }
    });
  });

  // Enhanced asset code generation
  function generateAssetCode(type) {
    const prefixMap = {
      laptop: "LAP",
      desktop: "PC",
      monitor: "MON",
      printer: "PRT",
      projector: "PRO",
      tablet: "TAB",
      smartphone: "PHN",
      server: "SRV",
      router: "NET",
      switch: "NET",
      other: "AST",
    };

    const prefix = prefixMap[type.toLowerCase()] || "AST";
    const timestamp = Date.now().toString().slice(-4);
    const random = Math.floor(Math.random() * 100)
      .toString()
      .padStart(2, "0");

    return `IT-${prefix}-${timestamp}${random}`;
  }

  // Auto-generate asset code when type changes
  const typeSelects = document.querySelectorAll('select[name="type"]');
  typeSelects.forEach(function (select) {
    select.addEventListener("change", function () {
      const assetCodeInput = this.closest("form").querySelector(
        'input[name="asset_code"]'
      );
      if (assetCodeInput && !assetCodeInput.value) {
        assetCodeInput.value = generateAssetCode(this.value);
      }
    });
  });

  // Enhanced confirmation dialogs
  window.confirmDelete = function (assetCode) {
    return new Promise((resolve) => {
      const modal = document.createElement("div");
      modal.className = "modal fade";
      modal.innerHTML = `
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header bg-danger text-white">
                            <h5 class="modal-title">
                                <i class="bi bi-exclamation-triangle"></i> Konfirmasi Hapus
                            </h5>
                        </div>
                        <div class="modal-body">
                            <p>Apakah Anda yakin ingin menghapus asset:</p>
                            <p class="fw-bold text-danger">"${assetCode}"</p>
                            <p class="text-muted">Tindakan ini tidak dapat dibatalkan!</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="button" class="btn btn-danger" id="confirmDeleteBtn">
                                <i class="bi bi-trash"></i> Hapus
                            </button>
                        </div>
                    </div>
                </div>
            `;

      document.body.appendChild(modal);
      const bootstrapModal = new bootstrap.Modal(modal);
      bootstrapModal.show();

      modal
        .querySelector("#confirmDeleteBtn")
        .addEventListener("click", function () {
          bootstrapModal.hide();
          resolve(true);
        });

      modal.addEventListener("hidden.bs.modal", function () {
        document.body.removeChild(modal);
        resolve(false);
      });
    });
  };

  // Update all delete links to use enhanced confirmation
  document
    .querySelectorAll('a[onclick*="confirmDelete"]')
    .forEach(function (link) {
      const originalOnclick = link.getAttribute("onclick");
      const assetCode = originalOnclick.match(/confirmDelete\('(.+?)'\)/)[1];

      link.removeAttribute("onclick");
      link.addEventListener("click", async function (event) {
        event.preventDefault();
        const confirmed = await confirmDelete(assetCode);
        if (confirmed) {
          window.location.href = this.href;
        }
      });
    });

  // Real-time form validation feedback
  const inputs = document.querySelectorAll(".form-control, .form-select");
  inputs.forEach(function (input) {
    input.addEventListener("blur", function () {
      if (this.checkValidity()) {
        this.classList.remove("is-invalid");
        this.classList.add("is-valid");
      } else {
        this.classList.remove("is-valid");
        this.classList.add("is-invalid");
      }
    });

    input.addEventListener("input", function () {
      if (this.classList.contains("is-invalid") && this.checkValidity()) {
        this.classList.remove("is-invalid");
        this.classList.add("is-valid");
      }
    });
  });

  // Enhanced date inputs
  const dateInputs = document.querySelectorAll('input[type="date"]');
  dateInputs.forEach(function (input) {
    // Set max date to today for purchase date
    if (input.name === "purchase_date") {
      input.max = new Date().toISOString().split("T")[0];
    }

    // Set min date to today for expected return date
    if (input.name === "expected_return_date") {
      input.min = new Date().toISOString().split("T")[0];
    }
  });

  // Auto-save form data to localStorage (for recovery)
  const forms = document.querySelectorAll("form");
  forms.forEach(function (form) {
    const formId = form.id || "form_" + Math.random().toString(36).substr(2, 9);

    // Load saved data
    const savedData = localStorage.getItem("form_data_" + formId);
    if (savedData) {
      try {
        const data = JSON.parse(savedData);
        Object.keys(data).forEach(function (key) {
          const input = form.querySelector(`[name="${key}"]`);
          if (input && input.type !== "password") {
            input.value = data[key];
          }
        });
      } catch (e) {
        console.log("Error loading saved form data:", e);
      }
    }

    // Save data on input
    form.addEventListener("input", function () {
      const formData = new FormData(form);
      const data = {};
      for (let [key, value] of formData.entries()) {
        if (key !== "password") {
          // Don't save passwords
          data[key] = value;
        }
      }
      localStorage.setItem("form_data_" + formId, JSON.stringify(data));
    });

    // Clear saved data on successful submit
    form.addEventListener("submit", function () {
      localStorage.removeItem("form_data_" + formId);
    });
  });

  // Keyboard shortcuts
  document.addEventListener("keydown", function (event) {
    // Ctrl/Cmd + K to focus search
    if ((event.ctrlKey || event.metaKey) && event.key === "k") {
      event.preventDefault();
      const searchInput = document.querySelector(".dataTables_filter input");
      if (searchInput) {
        searchInput.focus();
        searchInput.select();
      }
    }

    // Escape to close modals
    if (event.key === "Escape") {
      const openModal = document.querySelector(".modal.show");
      if (openModal) {
        const modal = bootstrap.Modal.getInstance(openModal);
        if (modal) {
          modal.hide();
        }
      }
    }
  });

  // Performance monitoring
  if ("performance" in window) {
    window.addEventListener("load", function () {
      setTimeout(function () {
        const perfData = performance.getEntriesByType("navigation")[0];
        console.log(
          "Page load time:",
          perfData.loadEventEnd - perfData.loadEventStart,
          "ms"
        );
      }, 0);
    });
  }

  // Add loading animation to page transitions
  const links = document.querySelectorAll(
    'a:not([href^="#"]):not([href^="javascript:"]):not([target="_blank"])'
  );
  links.forEach(function (link) {
    link.addEventListener("click", function () {
      if (this.href && this.href !== window.location.href) {
        document.body.style.opacity = "0.7";
        document.body.style.pointerEvents = "none";

        // Reset if page doesn't change (fallback)
        setTimeout(function () {
          document.body.style.opacity = "1";
          document.body.style.pointerEvents = "auto";
        }, 3000);
      }
    });
  });

  // Initialize animations
  const observerOptions = {
    threshold: 0.1,
    rootMargin: "0px 0px -50px 0px",
  };

  const observer = new IntersectionObserver(function (entries) {
    entries.forEach(function (entry) {
      if (entry.isIntersecting) {
        entry.target.classList.add("fade-in");
      }
    });
  }, observerOptions);

  // Observe cards and tables for animation
  document.querySelectorAll(".card, .table-responsive").forEach(function (el) {
    observer.observe(el);
  });

  console.log("IT Asset Management System initialized successfully");
});

// Utility functions
window.ITAssetUtils = {
  formatCurrency: function (amount) {
    return new Intl.NumberFormat("id-ID", {
      style: "currency",
      currency: "IDR",
    }).format(amount);
  },

  formatDate: function (date) {
    return new Intl.DateTimeFormat("id-ID", {
      year: "numeric",
      month: "long",
      day: "numeric",
    }).format(new Date(date));
  },

  showToast: function (message, type = "info") {
    const toastContainer =
      document.querySelector(".toast-container") || this.createToastContainer();
    const toast = document.createElement("div");
    toast.className = `toast align-items-center text-white bg-${type} border-0`;
    toast.setAttribute("role", "alert");
    toast.innerHTML = `
            <div class="d-flex">
                <div class="toast-body">${message}</div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
            </div>
        `;

    toastContainer.appendChild(toast);
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();

    toast.addEventListener("hidden.bs.toast", function () {
      toastContainer.removeChild(toast);
    });
  },

  createToastContainer: function () {
    const container = document.createElement("div");
    container.className = "toast-container position-fixed bottom-0 end-0 p-3";
    container.style.zIndex = "1080";
    document.body.appendChild(container);
    return container;
  },
};
