// Grand Plaza Hotel Management System - JavaScript

$(document).ready(function () {
    // Mobile Menu Toggle
    $('#menuToggle').click(function () {
        $('.sidebar').toggleClass('active');
        $('.sidebar-overlay').toggleClass('active');
    });

    // Close menu when clicking overlay
    $('.sidebar-overlay').click(function () {
        $('.sidebar').removeClass('active');
        $('.sidebar-overlay').removeClass('active');
    });

    // Close menu when clicking on a nav link
    $('.nav-link').click(function () {
        if ($(window).width() <= 768) {
            $('.sidebar').removeClass('active');
            $('.sidebar-overlay').removeClass('active');
        }
    });

    // Confirm before delete
    $('.delete-btn').click(function (e) {
        if (!confirm('Are you sure you want to delete this item?')) {
            e.preventDefault();
        }
    });

    // AJAX status update via select dropdown
    $('.status-select').change(function () {
        var id = $(this).data('id');
        var status = $(this).val();
        var table = $(this).data('table');
        $.post('ajax/update_status.php', { id: id, status: status, table: table }, function () {
            location.reload();
        });
    });

    // Auto set min dates on booking form
    var today = new Date().toISOString().split('T')[0];
    var checkIn = $('[name="check_in"]');
    var checkOut = $('[name="check_out"]');

    if (checkIn.length) {
        checkIn.attr('min', today);
        checkIn.on('change', function () {
            checkOut.attr('min', this.value);
            if (checkOut.val() && checkOut.val() <= this.value) {
                checkOut.val('');
            }
            updateNightCount();
        });
        checkOut.on('change', updateNightCount);
    }

    function updateNightCount() {
        var ci = checkIn.val(), co = checkOut.val();
        if (ci && co) {
            var nights = Math.round((new Date(co) - new Date(ci)) / 86400000);
            if ($('#night-count').length) {
                $('#night-count').text(nights + ' night(s)');
            }
        }
    }
});

// Export table to CSV
function exportToCSV(tableId, filename) {
    var table = document.getElementById(tableId);
    if (!table) return;
    var rows = table.querySelectorAll('tr');
    var csv = Array.from(rows).map(function (row) {
        return Array.from(row.querySelectorAll('td,th')).map(function (cell) {
            return '"' + cell.innerText.replace(/"/g, '""') + '"';
        }).join(',');
    }).join('\n');
    var blob = new Blob([csv], { type: 'text/csv' });
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = (filename || 'export') + '.csv';
    a.click();
}
