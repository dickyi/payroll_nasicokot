/**
 * Dashboard Super Admin JavaScript
 * Path: assets/js/custom/dashboard/super_admin.js
 * 
 * Requires: Chart.js (https://cdn.jsdelivr.net/npm/chart.js)
 */

(function() {
    'use strict';

    // ========================================
    // CONFIGURATION
    // ========================================
    const CONFIG = {
        chartColors: {
            primary: 'rgba(54, 162, 235, 1)',
            primaryLight: 'rgba(54, 162, 235, 0.1)',
            success: 'rgba(40, 167, 69, 1)',
            successLight: 'rgba(40, 167, 69, 0.1)',
            warning: 'rgba(255, 206, 86, 1)',
            warningLight: 'rgba(255, 206, 86, 0.1)',
            danger: 'rgba(220, 53, 69, 1)',
            dangerLight: 'rgba(220, 53, 69, 0.1)',
            info: 'rgba(23, 162, 184, 1)',
            infoLight: 'rgba(23, 162, 184, 0.1)',
            secondary: 'rgba(108, 117, 125, 1)',
            secondaryLight: 'rgba(108, 117, 125, 0.1)'
        },
        refreshInterval: 300000, // 5 minutes
        animationDuration: 1000
    };

    // ========================================
    // UTILITY FUNCTIONS
    // ========================================
    
    /**
     * Format number as Indonesian Rupiah
     */
    function formatRupiah(value) {
        if (value === null || value === undefined) return 'Rp 0';
        return 'Rp ' + value.toLocaleString('id-ID');
    }

    /**
     * Format number with abbreviation (Jt for million)
     */
    function formatAbbreviated(value) {
        if (value >= 1000000000) {
            return (value / 1000000000).toFixed(1) + ' M';
        }
        if (value >= 1000000) {
            return (value / 1000000).toFixed(0) + ' Jt';
        }
        if (value >= 1000) {
            return (value / 1000).toFixed(0) + ' Rb';
        }
        return value.toLocaleString('id-ID');
    }

    /**
     * Get chart tooltip callback for currency
     */
    function getCurrencyTooltipCallback() {
        return {
            callbacks: {
                label: function(context) {
                    return context.dataset.label + ': ' + formatRupiah(context.raw);
                }
            }
        };
    }

    /**
     * Get Y-axis ticks callback for currency
     */
    function getCurrencyTicksCallback() {
        return {
            callback: function(value) {
                return formatAbbreviated(value);
            }
        };
    }

    // ========================================
    // CHART INITIALIZATION
    // ========================================

    /**
     * Initialize Omset Chart (Bar Chart)
     */
    function initOmsetChart(chartData) {
        const ctx = document.getElementById('chartOmset');
        if (!ctx) return null;

        return new Chart(ctx.getContext('2d'), {
            type: 'bar',
            data: {
                labels: chartData.labels || [],
                datasets: [
                    {
                        label: 'Omset',
                        data: chartData.omset || [],
                        backgroundColor: 'rgba(54, 162, 235, 0.8)',
                        borderColor: 'rgba(54, 162, 235, 1)',
                        borderWidth: 1,
                        borderRadius: 4
                    },
                    {
                        label: 'Bonus',
                        data: chartData.bonus || [],
                        backgroundColor: 'rgba(255, 206, 86, 0.8)',
                        borderColor: 'rgba(255, 206, 86, 1)',
                        borderWidth: 1,
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    tooltip: getCurrencyTooltipCallback(),
                    legend: {
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            padding: 15
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: getCurrencyTicksCallback(),
                        grid: {
                            drawBorder: false
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                },
                animation: {
                    duration: CONFIG.animationDuration
                }
            }
        });
    }

    /**
     * Initialize Kehadiran Chart (Doughnut Chart)
     */
    function initKehadiranChart(chartData) {
        const ctx = document.getElementById('chartKehadiran');
        if (!ctx) return null;

        return new Chart(ctx.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: chartData.labels || [],
                datasets: [{
                    data: chartData.values || [],
                    backgroundColor: chartData.colors || [
                        '#28a745', '#17a2b8', '#ffc107', 
                        '#fd7e14', '#6f42c1', '#dc3545'
                    ],
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '60%',
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 15,
                            usePointStyle: true,
                            font: {
                                size: 11
                            }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((context.raw / total) * 100).toFixed(1);
                                return context.label + ': ' + context.raw + ' (' + percentage + '%)';
                            }
                        }
                    }
                },
                animation: {
                    duration: CONFIG.animationDuration
                }
            }
        });
    }

    /**
     * Initialize Penggajian Chart (Line Chart)
     */
    function initPenggajianChart(chartData) {
        const ctx = document.getElementById('chartPenggajian');
        if (!ctx) return null;

        const datasets = chartData.datasets || {};

        return new Chart(ctx.getContext('2d'), {
            type: 'line',
            data: {
                labels: chartData.labels || [],
                datasets: [
                    {
                        label: 'Total Gaji',
                        data: datasets.total || [],
                        borderColor: CONFIG.chartColors.primary,
                        backgroundColor: CONFIG.chartColors.primaryLight,
                        fill: true,
                        tension: 0.4,
                        borderWidth: 3,
                        pointRadius: 4,
                        pointHoverRadius: 6
                    },
                    {
                        label: 'Gaji Pokok',
                        data: datasets.gaji_pokok || [],
                        borderColor: CONFIG.chartColors.success,
                        backgroundColor: 'transparent',
                        fill: false,
                        tension: 0.4,
                        borderWidth: 2,
                        pointRadius: 3,
                        pointHoverRadius: 5
                    },
                    {
                        label: 'Bonus',
                        data: datasets.bonus || [],
                        borderColor: CONFIG.chartColors.warning,
                        backgroundColor: 'transparent',
                        fill: false,
                        tension: 0.4,
                        borderWidth: 2,
                        borderDash: [5, 5],
                        pointRadius: 3,
                        pointHoverRadius: 5
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    intersect: false,
                    mode: 'index'
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            padding: 15
                        }
                    },
                    tooltip: getCurrencyTooltipCallback()
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: getCurrencyTicksCallback(),
                        grid: {
                            drawBorder: false
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        }
                    }
                },
                animation: {
                    duration: CONFIG.animationDuration
                }
            }
        });
    }

    // ========================================
    // AJAX FUNCTIONS
    // ========================================

    /**
     * Refresh quick stats via AJAX
     */
    function refreshQuickStats() {
        if (typeof BASE_URL === 'undefined') return;
        
        fetch(BASE_URL + 'dashboard/get_quick_stats')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateQuickStats(data.data);
                }
            })
            .catch(error => console.error('Error refreshing stats:', error));
    }

    /**
     * Update quick stats in DOM
     */
    function updateQuickStats(stats) {
        // Update stat cards with animation
        const elements = {
            'karyawan_aktif': document.querySelector('[data-stat="karyawan_aktif"]'),
            'hadir_hari_ini': document.querySelector('[data-stat="hadir_hari_ini"]'),
            'omset_hari_ini': document.querySelector('[data-stat="omset_hari_ini"]'),
            'pending_approval': document.querySelector('[data-stat="pending_approval"]')
        };

        for (const [key, element] of Object.entries(elements)) {
            if (element && stats[key] !== undefined) {
                const newValue = key === 'omset_hari_ini' ? formatRupiah(stats[key]) : stats[key];
                animateValue(element, newValue);
            }
        }
    }

    /**
     * Animate value change
     */
    function animateValue(element, newValue) {
        element.style.opacity = '0.5';
        setTimeout(() => {
            element.textContent = newValue;
            element.style.opacity = '1';
        }, 150);
    }

    /**
     * Refresh notifications
     */
    function refreshNotifications() {
        if (typeof BASE_URL === 'undefined') return;
        
        fetch(BASE_URL + 'dashboard/get_notifications')
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    updateNotifications(data.data);
                }
            })
            .catch(error => console.error('Error refreshing notifications:', error));
    }

    /**
     * Update notifications in DOM
     */
    function updateNotifications(notifications) {
        const container = document.querySelector('.notifications-container');
        if (!container) return;

        container.innerHTML = '';
        notifications.forEach(notif => {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${notif.type} alert-dismissible fade show`;
            alertDiv.innerHTML = `
                <i class="${notif.icon} mr-2"></i>
                ${notif.message}
                <a href="${notif.url}" class="btn btn-sm btn-${notif.type} ml-3">
                    Lihat <i class="fas fa-arrow-right"></i>
                </a>
                <button type="button" class="close" data-dismiss="alert">
                    <span>&times;</span>
                </button>
            `;
            container.appendChild(alertDiv);
        });
    }

    // ========================================
    // EVENT HANDLERS
    // ========================================

    /**
     * Handle card collapse toggle
     */
    function initCardToggles() {
        document.querySelectorAll('[data-card-widget="collapse"]').forEach(button => {
            button.addEventListener('click', function() {
                const card = this.closest('.card');
                const cardBody = card.querySelector('.card-body');
                const icon = this.querySelector('i');

                if (cardBody.style.display === 'none') {
                    cardBody.style.display = '';
                    icon.classList.remove('fa-plus');
                    icon.classList.add('fa-minus');
                } else {
                    cardBody.style.display = 'none';
                    icon.classList.remove('fa-minus');
                    icon.classList.add('fa-plus');
                }
            });
        });
    }

    /**
     * Handle alert dismissal
     */
    function initAlertDismissal() {
        document.querySelectorAll('.alert .close').forEach(button => {
            button.addEventListener('click', function() {
                const alert = this.closest('.alert');
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 150);
            });
        });
    }

    // ========================================
    // INITIALIZATION
    // ========================================

    /**
     * Initialize Dashboard
     */
    function initDashboard() {
        // Initialize charts if data is available
        if (typeof CHART_OMSET !== 'undefined') {
            initOmsetChart(CHART_OMSET);
        }

        if (typeof CHART_KEHADIRAN !== 'undefined') {
            initKehadiranChart(CHART_KEHADIRAN);
        }

        if (typeof CHART_PENGGAJIAN !== 'undefined') {
            initPenggajianChart(CHART_PENGGAJIAN);
        }

        // Initialize event handlers
        initCardToggles();
        initAlertDismissal();

        // Set up auto-refresh (optional)
        // setInterval(refreshQuickStats, CONFIG.refreshInterval);
        // setInterval(refreshNotifications, CONFIG.refreshInterval);

        console.log('Dashboard initialized successfully');
    }

    // ========================================
    // EXPORT / GLOBAL ACCESS
    // ========================================

    // Make functions available globally
    window.DashboardAdmin = {
        init: initDashboard,
        initOmsetChart: initOmsetChart,
        initKehadiranChart: initKehadiranChart,
        initPenggajianChart: initPenggajianChart,
        refreshQuickStats: refreshQuickStats,
        refreshNotifications: refreshNotifications,
        formatRupiah: formatRupiah,
        formatAbbreviated: formatAbbreviated
    };

    // Auto-initialize when DOM is ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initDashboard);
    } else {
        initDashboard();
    }

})();