<style>
    @import url('https://fonts.bunny.net/css?family=bricolage-grotesque:500,600,700,800&display=swap');

    :root {
        color-scheme: light;
        --aq-purple: #a340bf;
        --aq-violet: #6b2380;
        --aq-violet-deep: #4e1960;
        --aq-ink: #2b1335;
        --aq-lavender: #f4e9f7;
        --aq-lavender-line: #e4d8ec;
        --aq-green: #5cbf40;
        --aq-green-ink: #276318;
        --aq-mint: #e9f7e4;
        --aq-slate: #1e1b24;
        --aq-muted: #5a4f69;
        --aq-canvas: #f3eff7;
        --aq-border: #dcd2e5;
        --aq-display: 'Bricolage Grotesque', 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
    }

    [x-cloak] {
        display: none !important;
    }

    /* ---------- Kanvas utama ---------- */
    .fi-body {
        background-color: var(--aq-canvas);
        background-image:
            radial-gradient(circle at 92% 4%, rgba(163, 64, 191, 0.06) 0%, transparent 34%),
            radial-gradient(circle at 18% 96%, rgba(92, 191, 64, 0.04) 0%, transparent 30%);
        color: var(--aq-slate);
    }

    /* ---------- Brand Logo ---------- */
    .aq-brand {
        display: inline-flex;
        align-items: center;
        gap: 0.65rem;
        min-width: 0;
    }

    .aq-brand-mark {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2.25rem;
        height: 2.25rem;
        flex-shrink: 0;
        border-radius: 0.65rem;
    }

    .aq-brand-img {
        width: 100%;
        height: 100%;
        object-fit: contain;
        transform: scale(1.08);
        display: block;
    }

    .aq-brand-text {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        white-space: nowrap;
        min-width: 0;
    }

    .aq-brand-name {
        font-family: var(--aq-display);
        font-weight: 700;
        font-size: 1rem;
        line-height: 1.1;
        letter-spacing: -0.02em;
        color: var(--aq-slate);
    }

    .aq-brand-badge {
        font-size: 0.6rem;
        font-weight: 700;
        letter-spacing: 0.09em;
        text-transform: uppercase;
        color: var(--aq-violet);
        background: var(--aq-lavender);
        border: 1px solid #e0c8ea;
        border-radius: 0.375rem;
        padding: 0.16rem 0.42rem;
        line-height: 1.2;
    }

    /* ---------- Sidebar Ungu Gelap Aqila ---------- */
    .fi-sidebar {
        background:
            radial-gradient(circle at 12% 0%, rgba(163, 64, 191, 0.28) 0%, transparent 42%),
            linear-gradient(180deg, #2b1335 0%, #371645 55%, #230f2b 100%);
        border-right: 1px solid rgba(255, 255, 255, 0.08);
        box-shadow: 4px 0 24px -16px rgba(43, 19, 53, 0.45);
    }

    .fi-sidebar-header {
        background: transparent;
        border-bottom: 1px solid rgba(255, 255, 255, 0.09);
    }

    .fi-sidebar-header .aq-brand-mark {
        background: rgba(255, 255, 255, 0.96);
        padding: 0.2rem;
        box-shadow: 0 4px 12px -4px rgba(0, 0, 0, 0.35);
    }

    .fi-sidebar-header .aq-brand-name {
        color: #ffffff;
    }

    .fi-sidebar-header .aq-brand-badge {
        color: #c8f7bb;
        background: rgba(92, 191, 64, 0.22);
        border-color: rgba(92, 191, 64, 0.42);
    }

    .fi-sidebar-header button,
    .fi-sidebar-close-btn,
    .fi-sidebar-open-collapse-sidebar-btn,
    .fi-sidebar-close-collapse-sidebar-btn {
        color: #e2d5ec !important;
    }

    .fi-sidebar-header button:hover,
    .fi-sidebar-close-btn:hover,
    .fi-sidebar-open-collapse-sidebar-btn:hover,
    .fi-sidebar-close-collapse-sidebar-btn:hover {
        color: #ffffff !important;
        background: rgba(255, 255, 255, 0.1) !important;
    }

    @media (min-width: 1024px) {
        .fi-sidebar:not(.fi-sidebar-open) .aq-brand-text {
            display: none;
        }
    }

    .fi-sidebar-nav {
        scrollbar-width: thin;
        scrollbar-color: rgba(255, 255, 255, 0.18) transparent;
    }

    .fi-sidebar-group-label {
        font-size: 0.67rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #cdb6df !important;
    }

    .fi-sidebar-group-btn,
    .fi-sidebar-group-collapse-btn,
    .fi-sidebar-group-btn svg,
    .fi-sidebar-group-collapse-btn svg {
        color: #cdb6df !important;
    }

    .fi-sidebar-item-btn {
        border-radius: 0.68rem;
        padding-block: 0.56rem;
        color: #efe6f6;
        transition: background-color 150ms ease, color 150ms ease;
    }

    .fi-sidebar-item-label {
        color: inherit !important;
        font-weight: 500;
    }

    .fi-sidebar-item-icon {
        color: #cbb2de !important;
        transition: color 150ms ease;
    }

    .fi-sidebar-item-btn:hover {
        background-color: rgba(255, 255, 255, 0.1) !important;
        color: #ffffff !important;
    }

    .fi-sidebar-item-btn:hover .fi-sidebar-item-icon {
        color: #ffffff !important;
    }

    .fi-sidebar-item.fi-active > .fi-sidebar-item-btn,
    .fi-sidebar-item-active > .fi-sidebar-item-btn,
    .fi-sidebar-item-btn[aria-current='page'] {
        background: linear-gradient(90deg, rgba(163, 64, 191, 0.44) 0%, rgba(163, 64, 191, 0.16) 100%) !important;
        box-shadow: inset 3px 0 0 var(--aq-green), 0 6px 14px -8px rgba(0, 0, 0, 0.4);
        color: #ffffff !important;
    }

    .fi-sidebar-item.fi-active > .fi-sidebar-item-btn .fi-sidebar-item-label,
    .fi-sidebar-item-active > .fi-sidebar-item-btn .fi-sidebar-item-label,
    .fi-sidebar-item-btn[aria-current='page'] .fi-sidebar-item-label {
        color: #ffffff !important;
        font-weight: 600;
    }

    .fi-sidebar-item.fi-active > .fi-sidebar-item-btn .fi-sidebar-item-icon,
    .fi-sidebar-item-active > .fi-sidebar-item-btn .fi-sidebar-item-icon,
    .fi-sidebar-item-btn[aria-current='page'] .fi-sidebar-item-icon {
        color: #b7f0a6 !important;
    }

    .fi-sidebar .fi-badge {
        background: rgba(255, 255, 255, 0.16);
        color: #ffffff;
        box-shadow: inset 0 0 0 1px rgba(255, 255, 255, 0.24);
    }

    /* ---------- Topbar ---------- */
    .fi-topbar {
        background-color: rgba(255, 255, 255, 0.96);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border-bottom: 1px solid var(--aq-border);
        box-shadow: 0 2px 10px -8px rgba(43, 19, 53, 0.18);
        position: sticky;
        top: 0;
        z-index: 25;
    }

    .fi-topbar::before {
        content: '';
        position: absolute;
        inset: 0 0 auto 0;
        height: 3px;
        background: linear-gradient(90deg, #6b2380 0%, #a340bf 55%, #5cbf40 100%);
        pointer-events: none;
    }

    /* ---------- Shortcut Publik Topbar ---------- */
    .aq-topbar-shortcuts {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        margin-inline-end: 0.35rem;
    }

    .aq-shortcut-direct,
    .aq-shortcut-trigger {
        display: inline-flex;
        align-items: center;
        gap: 0.4rem;
        height: 2.25rem;
        padding-inline: 0.78rem;
        border-radius: 9999px;
        font-size: 0.8125rem;
        font-weight: 600;
        line-height: 1;
        text-decoration: none;
        white-space: nowrap;
        cursor: pointer;
        transition: all 150ms ease;
    }

    .aq-shortcut-direct {
        background: var(--aq-mint);
        color: var(--aq-green-ink);
        border: 1px solid #b9e2ae;
    }

    .aq-shortcut-direct:hover {
        background: #daf2d2;
        border-color: #9dd48f;
        transform: translateY(-1px);
    }

    .aq-shortcut-direct svg,
    .aq-shortcut-trigger svg {
        width: 0.95rem;
        height: 0.95rem;
        flex-shrink: 0;
    }

    .aq-shortcut-dropdown-wrap {
        position: relative;
    }

    .aq-shortcut-trigger {
        background: #f8f4fb;
        color: var(--aq-violet);
        border: 1px solid #dbc6e6;
    }

    .aq-shortcut-trigger:hover {
        background: var(--aq-lavender);
        border-color: #c7a4dc;
    }

    .aq-chevron {
        transition: transform 160ms ease;
    }

    .aq-chevron.is-open {
        transform: rotate(180deg);
    }

    .aq-shortcut-menu {
        position: absolute;
        top: calc(100% + 0.55rem);
        right: 0;
        width: 16.5rem;
        padding: 0.45rem;
        background: #ffffff;
        border: 1px solid var(--aq-border);
        border-radius: 0.95rem;
        box-shadow: 0 20px 38px -14px rgba(43, 19, 53, 0.24), 0 4px 10px -4px rgba(43, 19, 53, 0.08);
        z-index: 60;
    }

    .aq-shortcut-menu-head {
        display: flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.45rem 0.65rem 0.55rem;
        margin-bottom: 0.2rem;
        border-bottom: 1px solid #eee7f4;
        font-size: 0.6875rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        color: var(--aq-muted);
    }

    .aq-shortcut-menu-dot {
        width: 0.45rem;
        height: 0.45rem;
        border-radius: 9999px;
        background: var(--aq-green);
    }

    .aq-shortcut-item {
        display: flex;
        align-items: center;
        gap: 0.65rem;
        padding: 0.55rem 0.6rem;
        border-radius: 0.65rem;
        text-decoration: none;
        color: var(--aq-slate);
        transition: background-color 140ms ease;
    }

    .aq-shortcut-item:hover {
        background: #f5eef9;
    }

    .aq-shortcut-item-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2rem;
        height: 2rem;
        flex-shrink: 0;
        border-radius: 0.55rem;
        background: var(--aq-lavender);
        color: var(--aq-violet);
    }

    .aq-shortcut-item-icon svg {
        width: 1.05rem;
        height: 1.05rem;
    }

    .aq-shortcut-item-copy {
        display: flex;
        flex-direction: column;
        min-width: 0;
        flex: 1;
    }

    .aq-shortcut-item-title {
        font-size: 0.825rem;
        font-weight: 600;
        color: var(--aq-slate);
        line-height: 1.25;
    }

    .aq-shortcut-item-desc {
        font-size: 0.72rem;
        color: var(--aq-muted);
        line-height: 1.25;
    }

    .aq-shortcut-item-ext {
        width: 0.9rem;
        height: 0.9rem;
        color: #8f80a1;
        flex-shrink: 0;
    }

    .aq-shortcut-item:hover .aq-shortcut-item-ext {
        color: var(--aq-violet);
    }

    @media (max-width: 640px) {
        .aq-shortcut-label,
        .aq-shortcut-dropdown-wrap {
            display: none;
        }

        .aq-shortcut-direct {
            padding-inline: 0.58rem;
        }
    }

    /* ---------- Hero Welcome Widget Dashboard ---------- */
    .aq-welcome {
        position: relative;
        overflow: hidden;
        border-radius: 1.15rem;
        padding: 1.5rem 1.75rem;
        background:
            radial-gradient(circle at 90% 18%, rgba(163, 64, 191, 0.36) 0%, transparent 45%),
            radial-gradient(circle at 8% 95%, rgba(92, 191, 64, 0.2) 0%, transparent 40%),
            linear-gradient(135deg, #2b1335 0%, #4e1960 55%, #6b2380 100%);
        color: #ffffff;
        box-shadow: 0 18px 36px -18px rgba(43, 19, 53, 0.48);
        border: 1px solid rgba(255, 255, 255, 0.12);
    }

    .aq-welcome::before {
        content: '';
        position: absolute;
        inset: 0;
        background-image:
            linear-gradient(to right, rgba(255, 255, 255, 0.05) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
        background-size: 32px 32px;
        -webkit-mask-image: radial-gradient(ellipse 75% 85% at 85% 35%, #000 15%, transparent 100%);
        mask-image: radial-gradient(ellipse 75% 85% at 85% 35%, #000 15%, transparent 100%);
        pointer-events: none;
    }

    .aq-welcome-inner {
        position: relative;
        z-index: 1;
        display: flex;
        flex-wrap: wrap;
        align-items: flex-end;
        justify-content: space-between;
        gap: 1.25rem 2rem;
    }

    .aq-welcome-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 0.45rem;
        padding: 0.26rem 0.72rem;
        border-radius: 9999px;
        background: rgba(255, 255, 255, 0.12);
        border: 1px solid rgba(255, 255, 255, 0.18);
        font-size: 0.72rem;
        font-weight: 600;
        color: #f3e8fa;
        margin-bottom: 0.65rem;
    }

    .aq-welcome-dot {
        width: 0.45rem;
        height: 0.45rem;
        border-radius: 9999px;
        background: var(--aq-green);
        box-shadow: 0 0 0 3px rgba(92, 191, 64, 0.25);
    }

    .aq-welcome-title {
        font-family: var(--aq-display);
        font-size: clamp(1.35rem, 2.3vw, 1.85rem);
        font-weight: 700;
        letter-spacing: -0.025em;
        line-height: 1.18;
        margin: 0;
        color: #ffffff;
    }

    .aq-welcome-sub {
        margin: 0.4rem 0 0;
        font-size: 0.875rem;
        color: rgba(244, 233, 247, 0.88);
    }

    .aq-welcome-actions {
        display: flex;
        flex-direction: column;
        align-items: flex-start;
        gap: 0.55rem;
    }

    @media (min-width: 900px) {
        .aq-welcome-actions {
            align-items: flex-end;
        }
    }

    .aq-welcome-label {
        font-size: 0.66rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: rgba(244, 233, 247, 0.76);
    }

    .aq-welcome-pills {
        display: flex;
        flex-wrap: wrap;
        gap: 0.45rem;
    }

    .aq-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.38rem;
        padding: 0.48rem 0.82rem;
        border-radius: 0.65rem;
        font-size: 0.78rem;
        font-weight: 600;
        text-decoration: none;
        white-space: nowrap;
        transition: all 150ms ease;
    }

    .aq-pill svg {
        width: 0.9rem;
        height: 0.9rem;
        flex-shrink: 0;
    }

    .aq-pill-green {
        background: var(--aq-green);
        color: #163a0c;
        border: 1px solid rgba(255, 255, 255, 0.25);
        box-shadow: 0 8px 18px -10px rgba(92, 191, 64, 0.65);
    }

    .aq-pill-green:hover {
        background: #6dcf51;
        transform: translateY(-1px);
    }

    .aq-pill-glass {
        background: rgba(255, 255, 255, 0.12);
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.2);
        backdrop-filter: blur(6px);
    }

    .aq-pill-glass:hover {
        background: rgba(255, 255, 255, 0.22);
        transform: translateY(-1px);
    }

    .aq-welcome-divider {
        position: relative;
        z-index: 1;
        margin-top: 1.15rem;
        padding-top: 0.95rem;
        border-top: 1px solid rgba(255, 255, 255, 0.14);
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
    }

    .aq-welcome-quick {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 0.4rem;
    }

    .aq-quick-link {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.3rem 0.68rem;
        border-radius: 9999px;
        background: rgba(255, 255, 255, 0.1);
        border: 1px solid rgba(255, 255, 255, 0.18);
        font-size: 0.74rem;
        font-weight: 500;
        color: #f4e9f7;
        text-decoration: none;
        transition: background-color 140ms ease;
    }

    .aq-quick-link:hover {
        background: rgba(255, 255, 255, 0.22);
        color: #ffffff;
    }

    /* ---------- Tipografi & Header Halaman ---------- */
    .fi-header-heading {
        font-family: var(--aq-display);
        font-weight: 700;
        letter-spacing: -0.025em;
        color: var(--aq-ink);
    }

    .fi-header-subheading {
        color: var(--aq-muted);
    }

    /* ---------- Kartu KPI sejajar & garis selang-seling ungu/hijau ---------- */
    .fi-wi-stats-overview-stats-ctn {
        align-items: stretch !important;
    }

    .fi-wi-stats-overview-stats-ctn > * {
        display: flex;
        height: 100%;
    }

    .fi-wi-stats-overview-stat {
        position: relative;
        overflow: hidden;
        display: flex !important;
        flex-direction: column;
        width: 100%;
        height: 100%;
        background-color: #ffffff !important;
        border: 1px solid var(--aq-border) !important;
        border-radius: 1rem !important;
        box-shadow:
            0 1px 2px rgba(43, 19, 53, 0.04),
            0 8px 20px -16px rgba(43, 19, 53, 0.18);
        transition: transform 170ms ease, border-color 170ms ease, box-shadow 170ms ease;
    }

    .fi-wi-stats-overview-stat::before {
        content: '';
        position: absolute;
        inset: 0 0 auto 0;
        height: 3.5px;
        background: linear-gradient(90deg, #6b2380 0%, #a340bf 100%);
    }

    .fi-wi-stats-overview-stats-ctn > :nth-child(2n) .fi-wi-stats-overview-stat::before,
    .fi-wi-stats-overview-stat:nth-child(2n)::before {
        background: linear-gradient(90deg, #276318 0%, #5cbf40 100%);
    }

    .fi-wi-stats-overview-stat:hover {
        transform: translateY(-2px);
        border-color: #c9b1db !important;
        box-shadow: 0 14px 28px -16px rgba(107, 35, 128, 0.28);
    }

    .fi-wi-stats-overview-stat-content {
        display: flex !important;
        flex-direction: column;
        flex: 1 1 auto;
        height: 100%;
        gap: 0.45rem;
    }

    .fi-wi-stats-overview-stat-label-ctn {
        min-height: 2.35rem;
        align-items: flex-start;
    }

    .fi-wi-stats-overview-stat-label {
        color: #4a3f59 !important;
        font-weight: 600 !important;
        line-height: 1.3;
    }

    .fi-wi-stats-overview-stat-value {
        font-family: var(--aq-display);
        font-variant-numeric: tabular-nums;
        letter-spacing: -0.03em;
        color: var(--aq-ink) !important;
        font-size: 1.875rem;
        line-height: 1.1;
    }

    .fi-wi-stats-overview-stat-description {
        margin-top: auto;
        padding-top: 0.25rem;
        font-weight: 500;
        line-height: 1.35;
    }

    /* ---------- Kartu Section, Account & Chart ---------- */
    .fi-account-widget,
    .fi-wi-chart,
    .fi-section:not(.fi-section-not-contained) {
        background-color: #ffffff !important;
        border: 1px solid var(--aq-border) !important;
        border-radius: 1rem !important;
        box-shadow:
            0 1px 2px rgba(43, 19, 53, 0.04),
            0 10px 24px -18px rgba(43, 19, 53, 0.16);
    }

    .fi-section-header-heading {
        font-family: var(--aq-display);
        color: var(--aq-ink);
        letter-spacing: -0.015em;
    }

    /* ---------- Tabel Jelas, Kontras Tinggi & Tidak Nyampur Latar ---------- */
    .fi-ta {
        background-color: transparent;
    }

    .fi-ta-ctn {
        background-color: #ffffff !important;
        border: 1px solid #d4c6e2 !important;
        border-radius: 1rem !important;
        box-shadow:
            0 2px 4px rgba(43, 19, 53, 0.04),
            0 14px 28px -20px rgba(43, 19, 53, 0.2) !important;
    }

    .fi-ta-header-ctn {
        background-color: #fcfafe !important;
        border-bottom: 1px solid #e1d6eb !important;
        border-top-left-radius: 1rem;
        border-top-right-radius: 1rem;
    }

    .fi-ta-header-heading {
        font-family: var(--aq-display);
        color: var(--aq-ink) !important;
        font-weight: 700 !important;
    }

    .fi-ta-header-description {
        color: #554a64 !important;
    }

    .fi-ta-header-toolbar {
        background-color: #fcfafe !important;
        border-bottom: 1px solid #e1d6eb !important;
    }

    .fi-ta-search-field .fi-input-wrp,
    .fi-ta-header-toolbar .fi-input-wrp {
        background-color: #ffffff !important;
        border: 1px solid #cfc0dd !important;
        box-shadow: 0 1px 2px rgba(43, 19, 53, 0.04);
    }

    .fi-ta-content-ctn,
    .fi-ta-content {
        background-color: #ffffff !important;
        overflow-x: auto;
    }

    .fi-ta-table {
        width: 100%;
        background-color: #ffffff !important;
        border-collapse: separate;
        border-spacing: 0;
        color: var(--aq-slate);
    }

    .fi-ta-table thead,
    .fi-ta-table thead tr {
        background-color: #ede4f5 !important;
    }

    .fi-ta-header-cell {
        background-color: #ede4f5 !important;
        border-bottom: 2px solid #c5a8dc !important;
        color: var(--aq-ink) !important;
        padding-block: 0.82rem !important;
        white-space: nowrap;
    }

    .fi-ta-header-cell-label,
    .fi-ta-header-cell button {
        color: var(--aq-ink) !important;
        font-size: 0.75rem !important;
        font-weight: 700 !important;
        letter-spacing: 0.03em;
        text-transform: uppercase;
    }

    .fi-ta-header-cell-sort-icon {
        color: var(--aq-violet) !important;
        opacity: 0.85;
    }

    .fi-ta-row {
        background-color: #ffffff !important;
        transition: background-color 120ms ease;
    }

    .fi-ta-table tbody tr:nth-child(even) {
        background-color: #f8f5fc !important;
    }

    .fi-ta-table tbody tr:hover {
        background-color: #efe3f8 !important;
    }

    .fi-ta-table tbody tr > td,
    .fi-ta-cell {
        border-bottom: 1px solid #e3daec !important;
        color: var(--aq-slate);
        vertical-align: middle;
    }

    .fi-ta-table tbody tr:last-child > td {
        border-bottom: none !important;
    }

    .fi-ta-text-item-label {
        color: var(--aq-slate);
        font-weight: 500;
    }

    .fi-ta-text-description {
        color: #554a64 !important;
    }

    .fi-ta-placeholder {
        color: #6a5f79 !important;
    }

    .fi-ta-col-wrp {
        color: inherit;
    }

    .fi-ta-empty-state {
        background-color: #ffffff !important;
    }

    .fi-ta-empty-state-heading {
        color: var(--aq-ink) !important;
        font-family: var(--aq-display);
    }

    .fi-ta-empty-state-description {
        color: #5a4f69 !important;
    }

    .fi-pagination,
    .fi-ta-ctn > .fi-pagination {
        background-color: #f8f4fc !important;
        border-top: 1px solid #dfd3ea !important;
        border-bottom-left-radius: 1rem;
        border-bottom-right-radius: 1rem;
        color: var(--aq-ink) !important;
    }

    .fi-pagination-overview {
        color: #4f435e !important;
        font-weight: 500;
    }

    /* ---------- Badge di luar sidebar lebih tegas ---------- */
    .fi-main .fi-badge {
        font-weight: 600;
        border: 1px solid currentColor;
        border-color: color-mix(in srgb, currentColor 24%, transparent);
    }

    /* ---------- Form input & tombol ---------- */
    .fi-input-wrp {
        background-color: #ffffff;
    }

    .fi-input-wrp:focus-within {
        box-shadow: 0 0 0 3px rgba(163, 64, 191, 0.14);
    }

    .fi-btn.fi-color-primary:not(.fi-outlined) {
        --text: #ffffff;
        --hover-text: #ffffff;
        --dark-text: #ffffff;
        --dark-hover-text: #ffffff;
        background-color: #6b2380;
        background-image: linear-gradient(135deg, #7c2a94 0%, #5a1c6d 100%);
        color: #ffffff !important;
        box-shadow: 0 8px 18px -10px rgba(107, 35, 128, 0.65);
    }

    .fi-btn.fi-color-primary:not(.fi-outlined):hover,
    .fi-btn.fi-color-primary:not(.fi-outlined):focus-visible {
        --text: #ffffff;
        --hover-text: #ffffff;
        --dark-text: #ffffff;
        --dark-hover-text: #ffffff;
        background-image: linear-gradient(135deg, #8d32a8 0%, #6b2380 100%);
        color: #ffffff !important;
    }

    .fi-btn.fi-color-primary:not(.fi-outlined) > .fi-icon,
    .fi-btn.fi-color-primary:not(.fi-outlined) > svg,
    .fi-btn.fi-color-primary:not(.fi-outlined) > span,
    .fi-btn.fi-color-info:not(.fi-outlined),
    .fi-btn.fi-color-info:not(.fi-outlined):hover,
    .fi-btn.fi-color-info:not(.fi-outlined):focus-visible,
    .fi-btn.fi-color-info:not(.fi-outlined) > .fi-icon,
    .fi-btn.fi-color-info:not(.fi-outlined) > svg,
    .fi-btn.fi-color-info:not(.fi-outlined) > span {
        --text: #ffffff;
        --hover-text: #ffffff;
        --dark-text: #ffffff;
        --dark-hover-text: #ffffff;
        color: #ffffff !important;
    }

    .fi-btn.fi-color-primary.fi-outlined,
    .fi-btn.fi-color-info.fi-outlined {
        background-image: none;
    }

    /* ---------- Layar Login ---------- */
    .fi-simple-layout {
        background:
            radial-gradient(circle at 86% 14%, rgba(163, 64, 191, 0.24) 0%, transparent 42%),
            radial-gradient(circle at 14% 88%, rgba(92, 191, 64, 0.16) 0%, transparent 38%),
            linear-gradient(145deg, #240f2d 0%, #3d164c 52%, #591d6d 100%);
        position: relative;
    }

    .fi-simple-layout::before {
        content: '';
        position: fixed;
        inset: 0;
        background-image:
            linear-gradient(to right, rgba(255, 255, 255, 0.04) 1px, transparent 1px),
            linear-gradient(to bottom, rgba(255, 255, 255, 0.04) 1px, transparent 1px);
        background-size: 40px 40px;
        pointer-events: none;
    }

    .fi-simple-main {
        position: relative;
        z-index: 1;
        overflow: hidden;
        border: 1px solid rgba(255, 255, 255, 0.28);
        border-radius: 1.25rem;
        background-color: #ffffff;
        box-shadow: 0 28px 64px -20px rgba(15, 6, 20, 0.58);
    }

    .fi-simple-main::before {
        content: '';
        position: absolute;
        inset: 0 0 auto 0;
        height: 4px;
        background: linear-gradient(90deg, #6b2380 0%, #a340bf 55%, #5cbf40 100%);
    }

    .fi-simple-header-heading {
        font-family: var(--aq-display);
        font-weight: 700;
        letter-spacing: -0.025em;
        color: var(--aq-ink);
    }

    .fi-simple-header-subheading {
        color: var(--aq-muted);
    }

    .aq-login-pill-wrap {
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .aq-login-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.42rem;
        border-radius: 9999px;
        border: 1px solid #e2cae9;
        background: #f8f1fb;
        padding: 0.28rem 0.78rem;
        font-size: 0.74rem;
        font-weight: 600;
        color: var(--aq-violet);
    }

    .aq-login-dot {
        width: 0.42rem;
        height: 0.42rem;
        border-radius: 9999px;
        background: var(--aq-green);
    }

    .aq-login-footer {
        margin-top: 1.25rem;
        padding-top: 1rem;
        border-top: 1px solid #ebe5f0;
        text-align: center;
    }

    .aq-login-back {
        display: inline-flex;
        align-items: center;
        gap: 0.32rem;
        color: var(--aq-violet);
        font-size: 0.8125rem;
        font-weight: 600;
        text-decoration: none;
        padding: 0.35rem 0.75rem;
        border-radius: 9999px;
        transition: background-color 140ms ease;
    }

    .aq-login-back:hover {
        background: var(--aq-lavender);
    }

    .aq-login-back svg {
        width: 0.95rem;
        height: 0.95rem;
    }
    /* ---------- Analitik & Grafik ---------- */
    .fi-wi-chart {
        position: relative;
        overflow: hidden;
        background-color: #ffffff !important;
        border: 1px solid #d4c6e2 !important;
        border-radius: 1rem !important;
    }

    .fi-wi-chart::before {
        content: '';
        position: absolute;
        inset: 0 0 auto 0;
        height: 3.5px;
        background: linear-gradient(90deg, #6b2380 0%, #a340bf 55%, #5cbf40 100%);
    }

    .fi-wi-chart .fi-section-header {
        border-bottom: 1px solid #ebe2f3;
        padding-bottom: 0.9rem;
    }

    .fi-wi-chart .fi-section-header-heading {
        font-family: var(--aq-display);
        color: var(--aq-ink) !important;
        font-weight: 700;
    }

    .fi-wi-chart .fi-section-header-description {
        color: #554a64 !important;
    }

    .fi-ta-table tbody td a:not(.fi-btn):not(.fi-badge) {
        color: var(--aq-violet);
        font-weight: 600;
    }

    .fi-ta-table tbody td a:not(.fi-btn):not(.fi-badge):hover {
        color: var(--aq-ink);
        text-decoration: underline;
    }

    .fi-ta-header-cell-sort-btn {
        color: var(--aq-ink) !important;
    }

    .fi-ta-filter-trigger-btn {
        background-color: #ffffff !important;
        border: 1px solid #cfc0dd !important;
        color: var(--aq-ink) !important;
    }

    .fi-ta-record-actions-cell .fi-btn,
    .fi-ta-actions .fi-link {
        font-weight: 600;
    }
</style>