<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Fokusin' }}</title>
    <style>
        :root {
            --ink: #172026;
            --muted: #6a7380;
            --line: #d9e0e7;
            --paper: #f6f8fb;
            --surface: #ffffff;
            --mint: #2fbf8f;
            --mint-dark: #158262;
            --mint-soft: #e9f8f2;
            --surface-soft: #f8fbfa;
            --coral: #f36f45;
            --yellow: #f6c85f;
            --blue: #3b82f6;
            --danger: #d64545;
        }

        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            color: var(--ink);
            background: var(--paper);
            font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            letter-spacing: 0;
        }

        a { color: inherit; text-decoration: none; }
        button, input, select, textarea { font: inherit; letter-spacing: 0; }
        button { cursor: pointer; }

        .shell {
            width: min(1180px, calc(100% - 32px));
            margin: 0 auto;
        }

        .topbar {
            position: sticky;
            top: 0;
            z-index: 10;
            border-bottom: 1px solid var(--line);
            background: rgba(246, 248, 251, 0.96);
            backdrop-filter: blur(12px);
        }

        .topbar-inner {
            display: flex;
            min-height: 68px;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 800;
        }

        .brand-mark {
            display: grid;
            width: 38px;
            height: 38px;
            place-items: center;
            border-radius: 8px;
            color: #fff;
            background: var(--mint-dark);
            font-weight: 900;
        }

        .nav-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            color: var(--muted);
            font-size: 14px;
        }

        .page {
            padding: 28px 0 44px;
        }

        .band {
            padding: 22px 0;
        }

        .grid {
            display: grid;
            gap: 16px;
        }

        .grid-2 { grid-template-columns: minmax(0, 1.2fr) minmax(320px, 0.8fr); }
        .grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .grid-5 { grid-template-columns: repeat(5, minmax(0, 1fr)); }

        .panel, .card {
            border: 1px solid var(--line);
            border-radius: 8px;
            background: var(--surface);
            box-shadow: 0 12px 28px rgba(23, 32, 38, 0.06);
        }

        .panel { padding: 18px; }
        .card { padding: 16px; }

        .hero {
            display: grid;
            grid-template-columns: minmax(0, 1fr) 360px;
            gap: 18px;
            align-items: stretch;
        }

        .hero-main {
            padding: 28px;
            border-radius: 8px;
            color: #fff;
            background:
                linear-gradient(135deg, rgba(21, 130, 98, 0.96), rgba(35, 54, 68, 0.94)),
                repeating-linear-gradient(90deg, rgba(255,255,255,0.16) 0 1px, transparent 1px 72px);
            overflow: hidden;
        }

        .eyebrow {
            margin: 0 0 10px;
            color: rgba(255,255,255,0.78);
            font-size: 13px;
            font-weight: 700;
            text-transform: uppercase;
        }

        h1, h2, h3, p { margin-top: 0; }
        h1 { margin-bottom: 10px; font-size: 34px; line-height: 1.12; }
        h2 { margin-bottom: 12px; font-size: 20px; }
        h3 { margin-bottom: 8px; font-size: 16px; }
        p { color: var(--muted); line-height: 1.55; }

        .hero-main p {
            max-width: 660px;
            color: rgba(255,255,255,0.82);
        }

        .metric {
            display: flex;
            min-height: 106px;
            flex-direction: column;
            justify-content: space-between;
        }

        .metric strong {
            font-size: 30px;
            line-height: 1;
        }

        .metric span, .small {
            color: var(--muted);
            font-size: 13px;
        }

        .tabs {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin: 18px 0;
        }

        .tab {
            display: inline-flex;
            align-items: center;
            min-height: 38px;
            padding: 0 12px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: #fff;
            color: var(--muted);
            font-size: 14px;
            font-weight: 700;
        }

        .tab.active {
            border-color: var(--mint-dark);
            color: var(--mint-dark);
            background: #e9f8f2;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
        }

        .field.full { grid-column: 1 / -1; }
        label { display: block; margin-bottom: 6px; font-size: 13px; font-weight: 800; }

        input, select, textarea {
            width: 100%;
            min-height: 42px;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: #fff;
            color: var(--ink);
            padding: 9px 11px;
            outline: none;
        }

        textarea { min-height: 92px; resize: vertical; }
        input:focus, select:focus, textarea:focus { border-color: var(--mint-dark); box-shadow: 0 0 0 3px rgba(47, 191, 143, 0.16); }

        .btn {
            display: inline-flex;
            min-height: 40px;
            align-items: center;
            justify-content: center;
            gap: 8px;
            border: 1px solid transparent;
            border-radius: 8px;
            padding: 0 13px;
            background: var(--ink);
            color: #fff;
            font-weight: 800;
        }

        .btn.secondary {
            border-color: var(--line);
            background: #fff;
            color: var(--ink);
        }

        .btn.danger {
            background: var(--danger);
        }

        .btn.mint {
            background: var(--mint-dark);
        }

        .item-list {
            display: grid;
            gap: 10px;
        }

        .item {
            display: grid;
            grid-template-columns: 42px minmax(0, 1fr) auto;
            gap: 12px;
            align-items: start;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: #fff;
            padding: 13px;
        }

        .check {
            display: grid;
            width: 38px;
            height: 38px;
            place-items: center;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: #f8fafc;
            color: var(--muted);
            font-weight: 900;
        }

        .check.done {
            border-color: var(--mint-dark);
            background: var(--mint-dark);
            color: #fff;
        }

        .item-title {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
            margin-bottom: 4px;
            font-weight: 850;
        }

        .item.done .item-title span:first-child {
            color: var(--muted);
            text-decoration: line-through;
        }

        .badge {
            display: inline-flex;
            min-height: 24px;
            align-items: center;
            border-radius: 999px;
            padding: 0 8px;
            background: #eef2f7;
            color: var(--muted);
            font-size: 12px;
            font-weight: 800;
        }

        .badge.high { background: #ffece8; color: #9f3b20; }
        .badge.medium { background: #fff5d9; color: #806014; }
        .badge.low { background: #e9f8f2; color: var(--mint-dark); }

        .item-actions {
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: 8px;
        }

        .inline-form { display: inline; }

        .timeline {
            display: grid;
            gap: 10px;
        }

        .timeline-row {
            display: grid;
            grid-template-columns: 92px minmax(0, 1fr);
            gap: 10px;
            align-items: start;
            padding-bottom: 10px;
            border-bottom: 1px solid var(--line);
        }

        .timeline-row:last-child { border-bottom: 0; padding-bottom: 0; }

        .notice {
            margin-bottom: 16px;
            border: 1px solid #bdebd9;
            border-radius: 8px;
            background: #ecfbf5;
            color: var(--mint-dark);
            padding: 11px 13px;
            font-weight: 750;
        }

        .error {
            margin-bottom: 16px;
            border: 1px solid #fac7c7;
            border-radius: 8px;
            background: #fff0f0;
            color: #a33232;
            padding: 11px 13px;
        }

        .auth-wrap {
            display: grid;
            min-height: 100vh;
            grid-template-columns: minmax(0, 1.08fr) minmax(380px, 0.92fr);
            background:
                radial-gradient(circle at top left, rgba(47, 191, 143, 0.18), transparent 34%),
                radial-gradient(circle at bottom right, rgba(21, 130, 98, 0.12), transparent 26%),
                #f3f7f5;
        }

        .auth-art {
            display: grid;
            align-content: center;
            padding: 42px;
            color: #fff;
            background:
                radial-gradient(circle at top, rgba(255,255,255,0.16), transparent 30%),
                linear-gradient(145deg, rgba(18, 117, 89, 0.98), rgba(23, 32, 38, 0.96)),
                repeating-linear-gradient(0deg, rgba(255,255,255,0.10) 0 1px, transparent 1px 62px);
        }

        .auth-art h1 { font-size: 42px; }
        .auth-art p { max-width: 560px; color: rgba(255,255,255,0.8); }

        .auth-panel {
            display: grid;
            align-content: center;
            padding: 32px;
            background:
                linear-gradient(180deg, rgba(255,255,255,0.76), rgba(255,255,255,0.92)),
                transparent;
        }

        .auth-panel .panel {
            box-shadow: 0 26px 60px rgba(23, 32, 38, 0.10);
        }

        .splitter {
            margin: 22px 0;
            border: 0;
            border-top: 1px solid var(--line);
        }

        .auth-art-inner {
            width: min(100%, 640px);
            margin: 0 auto;
        }

        .auth-brand {
            margin-bottom: 28px;
        }

        .auth-wrap-refined .brand-mark {
            border-radius: 14px;
            background: linear-gradient(135deg, #1cc28d, #0f8a66);
            box-shadow: 0 16px 36px rgba(8, 33, 27, 0.22);
        }

        .auth-wrap-refined .eyebrow {
            margin-bottom: 14px;
            letter-spacing: 0.12em;
        }

        .auth-lead {
            margin-bottom: 0;
            font-size: 17px;
            line-height: 1.7;
        }

        .auth-pill-row {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin: 28px 0 32px;
        }

        .auth-pill {
            display: inline-flex;
            align-items: center;
            min-height: 36px;
            padding: 0 14px;
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.08);
            color: #fff;
            font-size: 13px;
            font-weight: 700;
            backdrop-filter: blur(8px);
        }

        .auth-showcase {
            display: grid;
            gap: 14px;
            grid-template-columns: minmax(0, 1.05fr) minmax(220px, 0.95fr);
        }

        .auth-feature-card,
        .auth-stat-card,
        .auth-card,
        .register-box {
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 24px;
        }

        .auth-feature-card {
            padding: 22px;
            background: rgba(255, 255, 255, 0.10);
            backdrop-filter: blur(14px);
        }

        .auth-feature-card strong,
        .auth-stat-card strong {
            display: block;
            margin-bottom: 10px;
            color: #fff;
            font-size: 24px;
            line-height: 1.3;
        }

        .auth-feature-card p,
        .auth-stat-card p {
            margin-bottom: 0;
            color: rgba(255, 255, 255, 0.78);
        }

        .auth-feature-label,
        .auth-stat-card span {
            display: inline-flex;
            margin-bottom: 12px;
            color: rgba(255, 255, 255, 0.72);
            font-size: 12px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }

        .auth-stats {
            display: grid;
            gap: 14px;
        }

        .auth-stat-card {
            padding: 18px 18px 16px;
            background: rgba(7, 18, 21, 0.24);
            backdrop-filter: blur(12px);
        }

        .auth-stat-card strong {
            margin-bottom: 6px;
            font-size: 30px;
            line-height: 1;
        }

        .auth-card {
            padding: 28px;
            border-color: rgba(218, 227, 236, 0.95);
            background: rgba(255, 255, 255, 0.86);
            backdrop-filter: blur(14px);
        }

        .auth-card-head {
            margin-bottom: 20px;
        }

        .auth-kicker {
            display: inline-flex;
            align-items: center;
            min-height: 30px;
            margin-bottom: 12px;
            padding: 0 12px;
            border-radius: 999px;
            background: var(--mint-soft);
            color: var(--mint-dark);
            font-size: 12px;
            font-weight: 800;
        }

        .auth-card h2 {
            margin-bottom: 8px;
            font-size: 30px;
        }

        .auth-form {
            gap: 18px;
        }

        .auth-form-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
        }

        .check-row {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 0;
            color: var(--ink);
            font-size: 14px;
            font-weight: 700;
        }

        .check-row input {
            width: 18px;
            min-height: 18px;
            padding: 0;
            margin: 0;
            accent-color: var(--mint-dark);
            flex: 0 0 auto;
        }

        .auth-form-note {
            color: var(--muted);
            font-size: 13px;
            font-weight: 600;
        }

        .auth-submit,
        .auth-secondary {
            min-height: 48px;
            border-radius: 14px;
        }

        .auth-submit {
            box-shadow: 0 16px 30px rgba(21, 130, 98, 0.22);
        }

        .auth-trust {
            display: grid;
            gap: 12px;
            margin: 22px 0;
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }

        .auth-trust-item {
            padding: 16px;
            border: 1px solid var(--line);
            border-radius: 18px;
            background: var(--surface-soft);
        }

        .auth-trust-item strong {
            display: block;
            margin-bottom: 6px;
            font-size: 15px;
        }

        .auth-trust-item span {
            display: block;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.55;
        }

        .register-box {
            border-color: #dbe7e2;
            background: linear-gradient(180deg, #f9fcfb, #f4faf7);
            overflow: hidden;
        }

        .register-box summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding: 18px 20px;
            cursor: pointer;
            list-style: none;
            font-weight: 800;
            color: var(--ink);
        }

        .register-box summary::-webkit-details-marker {
            display: none;
        }

        .register-box summary::after {
            content: '+';
            display: inline-grid;
            width: 28px;
            height: 28px;
            place-items: center;
            border-radius: 999px;
            background: #fff;
            color: var(--mint-dark);
            font-size: 18px;
            line-height: 1;
            box-shadow: 0 8px 18px rgba(23, 32, 38, 0.08);
        }

        .register-box[open] summary::after {
            content: '-';
        }

        .auth-register-form {
            padding: 0 20px 20px;
        }

        .auth-back-link {
            display: inline-flex;
            margin-bottom: 14px;
            color: var(--mint-dark);
            font-size: 13px;
            font-weight: 800;
        }

        .login-choice-grid {
            display: grid;
            gap: 14px;
        }

        .login-choice-option {
            display: grid;
            gap: 8px;
            min-height: 168px;
            align-content: start;
            border: 1px solid var(--line);
            border-radius: 18px;
            padding: 18px;
            background: #fff;
            transition: transform 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
        }

        .login-choice-option:hover {
            transform: translateY(-2px);
            border-color: var(--mint-dark);
            box-shadow: 0 18px 36px rgba(23, 32, 38, 0.10);
        }

        .login-choice-icon {
            display: grid;
            width: 42px;
            height: 42px;
            place-items: center;
            border-radius: 12px;
            color: #fff;
            background: var(--mint-dark);
            font-weight: 900;
        }

        .login-choice-option.admin .login-choice-icon {
            background: var(--ink);
        }

        .login-choice-option strong {
            font-size: 22px;
        }

        .login-choice-option p {
            margin-bottom: 0;
        }

        .login-choice-demo {
            display: inline-flex;
            width: fit-content;
            min-height: 28px;
            align-items: center;
            border-radius: 999px;
            padding: 0 10px;
            background: var(--mint-soft);
            color: var(--mint-dark);
            font-size: 12px;
            font-weight: 800;
        }

        .spotify-auth-page {
            min-height: 100vh;
            display: grid;
            place-items: start center;
            padding: 72px 20px 48px;
            background:
                radial-gradient(circle at top, rgba(30, 215, 96, 0.10), transparent 34%),
                linear-gradient(180deg, #181818 0%, #101010 42%, #0b0b0b 100%);
            color: #fff;
        }

        .spotify-auth-card {
            width: min(100%, 420px);
            display: grid;
            gap: 24px;
            padding: 0;
            background: transparent;
            border: 0;
            box-shadow: none;
        }

        .spotify-choice-card {
            width: min(100%, 530px);
        }

        .spotify-brand {
            display: inline-flex;
            justify-self: center;
            align-items: center;
            gap: 10px;
            color: #fff;
            font-size: 20px;
            font-weight: 900;
        }

        .spotify-brand-mark {
            display: grid;
            width: 34px;
            height: 34px;
            place-items: center;
            border-radius: 999px;
            background: #1ed760;
            color: #07120b;
            font-size: 16px;
            font-weight: 950;
        }

        .spotify-auth-head {
            display: grid;
            gap: 12px;
            text-align: center;
        }

        .spotify-auth-head h1 {
            margin: 0;
            color: #fff;
            font-size: 48px;
            line-height: 1.15;
            font-weight: 950;
        }

        .spotify-auth-head p {
            width: min(100%, 430px);
            margin: 0 auto;
            color: #c9c9c9;
            font-size: 15px;
            line-height: 1.6;
        }

        .spotify-role-switch {
            justify-self: center;
            color: #fff;
            font-size: 14px;
            font-weight: 800;
            text-decoration: underline;
            text-underline-offset: 4px;
        }

        .spotify-login-form,
        .spotify-register-form {
            display: grid;
            gap: 16px;
        }

        .spotify-login-form label,
        .spotify-register-form label {
            color: #fff;
            font-size: 13px;
            font-weight: 850;
        }

        .spotify-login-form input,
        .spotify-register-form input {
            min-height: 50px;
            border: 1px solid #727272;
            border-radius: 4px;
            background: #121212;
            color: #fff;
            padding: 12px 14px;
        }

        .spotify-login-form input:focus,
        .spotify-register-form input:focus {
            border-color: #fff;
            box-shadow: 0 0 0 1px #fff;
        }

        .spotify-check-row {
            display: inline-flex;
            align-items: center;
            gap: 10px;
            margin: 0;
            color: #fff;
            font-size: 14px;
            font-weight: 700;
        }

        .spotify-check-row input {
            width: 18px;
            min-height: 18px;
            accent-color: #1ed760;
            padding: 0;
        }

        .spotify-primary-button,
        .spotify-secondary-button {
            min-height: 50px;
            border: 0;
            border-radius: 999px;
            padding: 0 24px;
            font-weight: 950;
            color: #000;
            background: #1ed760;
        }

        .spotify-primary-button:hover,
        .spotify-secondary-button:hover {
            transform: scale(1.02);
            background: #3be477;
        }

        .spotify-secondary-button {
            width: 100%;
            background: #fff;
        }

        .spotify-role-stack {
            display: grid;
            gap: 12px;
        }

        .spotify-role-button {
            min-height: 64px;
            display: grid;
            grid-template-columns: 42px minmax(0, 1fr);
            align-items: center;
            gap: 14px;
            border: 1px solid #727272;
            border-radius: 999px;
            padding: 10px 18px;
            color: #fff;
            background: transparent;
        }

        .spotify-role-button:hover {
            border-color: #fff;
            transform: scale(1.01);
        }

        .spotify-role-icon {
            display: grid;
            width: 34px;
            height: 34px;
            place-items: center;
            border-radius: 999px;
            color: #07120b;
            background: #1ed760;
            font-weight: 950;
        }

        .spotify-role-icon.dark {
            color: #fff;
            background: #272727;
            border: 1px solid #727272;
        }

        .spotify-role-button strong {
            display: block;
            margin-bottom: 2px;
            font-size: 16px;
        }

        .spotify-role-button small {
            display: block;
            color: #b3b3b3;
            font-size: 13px;
            line-height: 1.35;
        }

        .spotify-divider {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            gap: 16px;
            align-items: center;
            color: #fff;
            font-size: 14px;
            font-weight: 800;
        }

        .spotify-divider::before,
        .spotify-divider::after {
            content: '';
            height: 1px;
            background: #292929;
        }

        .spotify-demo-list {
            display: grid;
            gap: 8px;
            color: #b3b3b3;
            text-align: center;
            font-size: 13px;
        }

        .spotify-register-box {
            border-top: 1px solid #292929;
            padding-top: 24px;
        }

        .spotify-register-box summary {
            display: block;
            margin-bottom: 18px;
            color: #fff;
            text-align: center;
            cursor: pointer;
            list-style: none;
            font-size: 15px;
            font-weight: 900;
            text-decoration: underline;
            text-underline-offset: 4px;
        }

        .spotify-register-box summary::-webkit-details-marker {
            display: none;
        }

        .spotify-register-link {
            display: grid;
            gap: 8px;
            padding-top: 8px;
            text-align: center;
            color: #b3b3b3;
            font-size: 15px;
        }

        .spotify-register-link a {
            color: #fff;
            font-weight: 900;
            text-decoration: underline;
            text-underline-offset: 4px;
        }

        .spotify-notice,
        .spotify-error {
            margin: 0;
            border-radius: 4px;
            padding: 13px 14px;
            font-size: 14px;
        }

        .spotify-notice {
            border-color: rgba(30, 215, 96, 0.35);
            background: rgba(30, 215, 96, 0.12);
            color: #9ff4bb;
        }

        .spotify-error {
            border-color: rgba(214, 69, 69, 0.55);
            background: rgba(214, 69, 69, 0.14);
            color: #ffb4b4;
        }

        .admin-hero-main {
            background:
                linear-gradient(135deg, rgba(23, 32, 38, 0.98), rgba(21, 130, 98, 0.88)),
                repeating-linear-gradient(90deg, rgba(255,255,255,0.12) 0 1px, transparent 1px 72px);
        }

        .admin-control-grid {
            margin-bottom: 22px;
        }

        .admin-action-grid {
            margin-bottom: 22px;
        }

        .admin-form-button {
            width: 100%;
            margin-top: 25px;
        }

        .admin-control-panel p {
            margin-bottom: 16px;
        }

        .admin-section-label {
            display: inline-flex;
            min-height: 26px;
            align-items: center;
            margin-bottom: 10px;
            border-radius: 999px;
            padding: 0 10px;
            background: var(--mint-soft);
            color: var(--mint-dark);
            font-size: 12px;
            font-weight: 800;
        }

        .admin-mini-list {
            display: grid;
            gap: 8px;
        }

        .admin-mini-list span {
            display: block;
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 9px 10px;
            background: var(--surface-soft);
            color: var(--ink);
            font-size: 13px;
            font-weight: 700;
        }

        .admin-table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        .admin-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 560px;
        }

        .admin-table th,
        .admin-table td {
            border-bottom: 1px solid var(--line);
            padding: 11px 10px;
            text-align: left;
            vertical-align: top;
            font-size: 14px;
        }

        .admin-table th {
            color: var(--muted);
            font-size: 12px;
            font-weight: 900;
            text-transform: uppercase;
        }

        .admin-table tr:last-child td {
            border-bottom: 0;
        }

        .admin-item-marker {
            display: inline-grid;
            width: 42px;
            min-height: 38px;
            place-items: center;
            border: 1px solid var(--line);
            border-radius: 8px;
            background: var(--surface-soft);
            color: var(--mint-dark);
            font-size: 11px;
            font-weight: 900;
        }

        .module-card-grid {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            gap: 12px;
        }

        .module-card {
            display: grid;
            min-height: 188px;
            align-content: start;
            gap: 10px;
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 16px;
            background: #fff;
            box-shadow: 0 12px 28px rgba(23, 32, 38, 0.05);
        }

        .module-card:hover {
            border-color: var(--mint-dark);
            transform: translateY(-2px);
        }

        .module-card-kicker {
            color: var(--mint-dark);
            font-size: 12px;
            font-weight: 900;
            text-transform: uppercase;
        }

        .module-card strong {
            font-size: 18px;
        }

        .module-card p {
            margin: 0;
            font-size: 13px;
        }

        .module-card-action {
            align-self: end;
            color: var(--ink);
            font-size: 13px;
            font-weight: 900;
        }

        .module-nav {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .module-nav-link {
            display: inline-flex;
            min-height: 40px;
            align-items: center;
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 0 12px;
            background: #fff;
            color: var(--muted);
            font-size: 14px;
            font-weight: 800;
        }

        .module-nav-link.active {
            border-color: var(--mint-dark);
            background: var(--mint-soft);
            color: var(--mint-dark);
        }

        @media (max-width: 980px) {
            .grid-2, .grid-3, .grid-5, .hero, .auth-wrap { grid-template-columns: 1fr; }
            .module-card-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
            .auth-art {
                min-height: auto;
                padding: 34px 24px;
            }
            .auth-showcase,
            .auth-trust {
                grid-template-columns: 1fr;
            }
            .auth-panel {
                padding: 24px;
            }
        }

        @media (max-width: 680px) {
            .shell { width: min(100% - 20px, 1180px); }
            .page { padding-top: 16px; }
            .hero-main { padding: 20px; }
            h1 { font-size: 28px; }
            .form-grid { grid-template-columns: 1fr; }
            .item { grid-template-columns: 38px minmax(0, 1fr); }
            .item-actions { grid-column: 1 / -1; justify-content: flex-start; }
            .topbar-inner { align-items: flex-start; flex-direction: column; padding: 12px 0; }
            .nav-actions { flex-wrap: wrap; }
            .auth-wrap {
                background: #f3f7f5;
            }
            .auth-art,
            .auth-panel {
                padding: 20px;
            }
            .auth-art h1 {
                font-size: 32px;
            }
            .auth-lead {
                font-size: 15px;
            }
            .auth-card {
                padding: 20px;
                border-radius: 20px;
            }
            .auth-card h2 {
                font-size: 26px;
            }
            .register-box summary,
            .auth-register-form {
                padding-left: 16px;
                padding-right: 16px;
            }
            .spotify-auth-page {
                place-items: start center;
                padding: 42px 18px 36px;
            }
            .spotify-auth-head h1 {
                font-size: 38px;
            }
            .spotify-role-button {
                grid-template-columns: 36px minmax(0, 1fr);
                border-radius: 18px;
                padding: 12px;
            }
            .module-card-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    @yield('body')
</body>
</html>
