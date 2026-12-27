<style>
    :root {
        color-scheme: light;
    }

    .fi-body {
        background-color: #f6f4f8;
    }

    .fi-topbar {
        background-color: rgba(255, 255, 255, 0.94);
        backdrop-filter: blur(8px);
        border-bottom: 1px solid #e7e1ee;
        box-shadow: none;
    }

    .fi-sidebar {
        background-color: #ffffff;
        border-right: 1px solid #e7e1ee;
    }

    .fi-sidebar-header {
        border-bottom: 1px solid #f0ebf5;
    }

    .fi-sidebar-group-label {
        font-size: 0.6875rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: #746a82;
    }

    .fi-sidebar-item-btn {
        border-radius: 0.625rem;
        transition: background-color 140ms ease, color 140ms ease;
    }

    .fi-simple-layout {
        background-color: #f6f4f8;
        background-image:
            linear-gradient(to right, rgba(107, 35, 128, 0.04) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(107, 35, 128, 0.04) 1px, transparent 1px);
        background-size: 36px 36px;
    }

    .fi-simple-main {
        border: 1px solid #e2dce8;
        border-top: 2px solid #6b2380;
        border-radius: 1rem;
        background-color: #ffffff;
        box-shadow:
            0 1px 2px rgba(30, 27, 36, 0.04),
            0 14px 34px -14px rgba(43, 19, 53, 0.14);
    }

    .fi-simple-header-heading {
        font-weight: 700;
        letter-spacing: -0.02em;
        color: #1e1b24;
    }

    .fi-simple-header-subheading {
        color: #5b5367;
    }

    .fi-wi-stats-overview-stat,
    .fi-account-widget,
    .fi-ta-ctn,
    .fi-section:not(.fi-section-not-contained) {
        border: 1px solid #e7e1ee;
        border-radius: 0.875rem;
        box-shadow: 0 1px 2px rgba(30, 27, 36, 0.04);
    }

    .fi-wi-stats-overview-stat {
        transition: border-color 160ms ease, box-shadow 160ms ease;
    }

    .fi-wi-stats-overview-stat:hover {
        border-color: #d2c1e2;
        box-shadow: 0 6px 18px -10px rgba(107, 35, 128, 0.16);
    }

    .fi-wi-stats-overview-stat-value {
        font-variant-numeric: tabular-nums;
        letter-spacing: -0.025em;
    }

    .fi-ta-header-cell {
        background-color: #faf8fc;
    }

    .fi-ta-row:hover {
        background-color: #fcfbfe;
    }
</style>