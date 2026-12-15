<style>
    body {
        font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif !important;
        background-color: #f8fafc !important;
        color: #0f172a !important;
        font-size: 13px !important;
        line-height: 1.5 !important;
    }
    .page-container { max-width: 1440px; margin: 0 auto; }
    .shadcn-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 14px 18px;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
    }
    .shadcn-icon-box {
        width: 34px;
        height: 34px;
        border-radius: 6px;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        color: #475569;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 13px;
        flex-shrink: 0;
    }
    .shadcn-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03);
        margin-bottom: 18px;
        overflow: hidden;
    }
    .shadcn-card-header {
        padding: 14px 18px;
        border-bottom: 1px solid #f1f5f9;
        display: flex;
        justify-content: space-between;
        align-items: center;
        background: #ffffff;
        flex-wrap: wrap;
        gap: 10px;
    }
    .shadcn-card-body { padding: 18px; }
    .shadcn-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        padding: 0 12px;
        height: 34px;
        font-size: 12.5px;
        font-weight: 500;
        cursor: pointer;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #334155;
        transition: all 0.12s ease;
        text-decoration: none;
        white-space: nowrap;
    }
    .shadcn-btn:hover { background: #f8fafc; border-color: #cbd5e1; color: #0f172a; }
    .shadcn-btn:disabled { opacity: 0.55; cursor: not-allowed; }
    .shadcn-btn-sm { height: 28px; padding: 0 10px; font-size: 11.5px; border-radius: 5px; }
    .shadcn-btn-primary {
        background: #0f172a !important;
        border-color: #0f172a !important;
        color: #ffffff !important;
    }
    .shadcn-btn-primary:hover { background: #1e293b !important; border-color: #1e293b !important; }
    .shadcn-badge {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 2px 8px;
        font-size: 11px;
        font-weight: 500;
        border-radius: 9999px;
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #e2e8f0;
        white-space: nowrap;
    }
    .status-dot { width: 6px; height: 6px; border-radius: 50%; display: inline-block; flex-shrink: 0; }
    .status-dot-ok { background: #16a34a; }
    .status-dot-warn { background: #d97706; }
    .status-dot-muted { background: #94a3b8; }
    .shadcn-input, .shadcn-select, .shadcn-textarea {
        width: 100%;
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 7px 11px;
        font-size: 13px;
        color: #0f172a;
        outline: none;
        transition: border-color 0.15s;
    }
    .shadcn-input:focus, .shadcn-select:focus, .shadcn-textarea:focus {
        border-color: #0f172a;
        box-shadow: 0 0 0 2px rgba(15, 23, 42, 0.06);
    }
    .shadcn-label {
        display: block;
        font-size: 12px;
        font-weight: 500;
        color: #334155;
        margin-bottom: 5px;
    }
    .shadcn-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 6px;
        margin-bottom: 16px;
    }
    .shadcn-tab {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 12px;
        font-size: 12px;
        font-weight: 500;
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        color: #475569;
        text-decoration: none;
        cursor: pointer;
    }
    .shadcn-tab:hover { background: #f8fafc; color: #0f172a; }
    .shadcn-tab.active {
        background: #0f172a;
        border-color: #0f172a;
        color: #ffffff;
    }
    .shadcn-table {
        width: 100%;
        border-collapse: collapse;
    }
    .shadcn-table th, .shadcn-table td {
        white-space: normal !important;
        word-break: break-word;
        vertical-align: middle !important;
        height: auto !important;
    }
    .shadcn-table th {
        text-align: left;
        padding: 10px 14px;
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: #64748b;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }
    .shadcn-table td {
        padding: 11px 14px;
        border-bottom: 1px solid #f1f5f9;
        font-size: 12.5px;
        color: #0f172a;
    }
    .shadcn-table tr:hover td { background: #f8fafc; }
    .clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }
</style>
