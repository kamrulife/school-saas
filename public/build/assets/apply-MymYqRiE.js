const n=`/* Online admission form — website shell */
.apply-panel {
    background: #fff;
    padding: 22px 18px 28px;
    margin: 12px 0 28px;
    box-shadow: #000 0 0 3px;
}

.apply-heading {
    margin: 0 0 6px;
    padding-bottom: 14px;
    text-align: center;
    font-size: 28px;
    font-weight: 700;
    color: #0b3d6e;
    font-family: 'Siyam Rupali', Arial, sans-serif;
    position: relative;
}

.apply-heading::after {
    content: "";
    position: absolute;
    left: 50%;
    bottom: 0;
    width: 120px;
    height: 2px;
    background: #f15a22;
    transform: translateX(-50%);
}

.apply-heading::before {
    content: "◆◆";
    position: absolute;
    left: 50%;
    bottom: -7px;
    transform: translateX(-50%);
    color: #f15a22;
    font-size: 10px;
    letter-spacing: 1px;
    line-height: 1;
    background: #fff;
    padding: 0 6px;
    z-index: 1;
}

.apply-sub {
    text-align: center;
    color: #5a6775;
    font-size: 14px;
    line-height: 1.55;
    margin: 18px auto 22px;
    max-width: 640px;
}

.apply-fee-notice {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    gap: 8px 16px;
    margin: -8px 0 18px;
    padding: 12px 14px;
    border: 1px solid #b9d2e8;
    border-radius: 6px;
    background: #eef6fc;
    color: #0b3d6e;
    font-size: 13px;
}

.apply-fee-notice .is-error,
.apply-global-error {
    color: #b42318;
}

.apply-payment-message {
    max-width: 620px;
    margin: 0 auto 14px;
    padding: 10px 14px;
    border-radius: 5px;
    font-size: 13px;
    font-weight: 600;
}

.apply-payment-message.is-success {
    background: #e9f8ef;
    color: #15723a;
}

.apply-payment-message.is-error {
    background: #fff0ee;
    color: #b42318;
}

.apply-global-error {
    margin: -8px 0 14px;
    font-size: 13px;
    font-weight: 600;
}

.apply-section {
    margin-bottom: 18px;
    border: 1px solid #d7dee7;
    border-radius: 4px;
    overflow: hidden;
}

.apply-section-title {
    margin: 0;
    padding: 11px 14px;
    background: #0b3d6e;
    color: #fff;
    font-size: 15px;
    font-weight: 700;
}

.apply-section-title .fa {
    margin-right: 6px;
    color: #ffd7c2;
}

.apply-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 14px;
    padding: 16px;
    background: #f8fafc;
}

.apply-field {
    display: flex;
    flex-direction: column;
    gap: 5px;
    margin: 0;
    font-size: 13px;
    font-weight: 600;
    color: #334;
}

.apply-field em {
    color: #c0392b;
    font-style: normal;
}

.apply-field--wide {
    grid-column: 1 / -1;
}

.apply-field input,
.apply-field select {
    height: 40px;
    padding: 0 12px;
    border: 1px solid #c5d0dc;
    border-radius: 4px;
    background: #fff;
    font-size: 14px;
    font-weight: 400;
    color: #222;
}

.apply-field input[type="file"] {
    height: auto;
    padding: 8px 10px;
}

.apply-photo-preview {
    display: flex;
    align-items: center;
    gap: 12px;
    width: fit-content;
    margin-top: 4px;
    padding: 8px;
    border: 1px solid #c5d0dc;
    border-radius: 6px;
    background: #fff;
}

.apply-photo-preview img {
    display: block;
    width: 100px;
    height: 100px;
    border-radius: 5px;
    object-fit: cover;
    border: 1px solid #d7dee7;
}

.apply-photo-preview span {
    color: #5a6775;
    font-size: 12px;
    font-weight: 600;
}

.apply-photos {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
}

.apply-photo-card {
    position: relative;
    display: flex;
    flex-direction: column;
    gap: 6px;
    cursor: pointer;
    color: #334;
    font-size: 13px;
    font-weight: 600;
}

.apply-photo-card > span:first-child small {
    color: #6b7785;
    font-weight: 400;
}

.apply-photo-card input[type="file"] {
    position: absolute;
    width: 1px;
    height: 1px;
    opacity: 0;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
}

.apply-photo-card-box {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 6px;
    width: 100%;
    min-height: 140px;
    overflow: hidden;
    border: 1.5px dashed #9dabb9;
    border-radius: 8px;
    background: #fff;
    color: #788797;
    font-size: 28px;
    transition: border-color 0.2s, background 0.2s, box-shadow 0.2s;
}

.apply-photo-card-box em {
    font-size: 12px;
    font-style: normal;
    font-weight: 500;
    color: #6b7785;
}

.apply-photo-card:hover .apply-photo-card-box,
.apply-photo-card:focus-within .apply-photo-card-box {
    border-color: #0b3d6e;
    background: #eef5fb;
    box-shadow: 0 0 0 3px rgba(11, 61, 110, 0.08);
}

.apply-photo-card-box img {
    width: 100%;
    height: 140px;
    object-fit: cover;
}

.apply-photo-error {
    color: #c0392b;
    font-size: 11px;
    font-weight: 500;
}

.apply-hint {
    color: #6b7785;
    font-size: 11px;
    font-weight: 500;
}

.apply-field input:focus,
.apply-field select:focus {
    outline: none;
    border-color: #0b3d6e;
    box-shadow: 0 0 0 2px rgba(11, 61, 110, 0.12);
}

.apply-field input.is-error,
.apply-field select.is-error {
    border-color: #c0392b;
}

.apply-field small {
    color: #c0392b;
    font-weight: 500;
    font-size: 12px;
}

.apply-hint {
    color: #6b7785 !important;
}

.apply-actions {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-top: 8px;
}

.apply-note {
    margin: 0;
    color: #6b7785;
    font-size: 13px;
}

.apply-submit {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    height: 42px;
    padding: 0 22px;
    border: none;
    border-radius: 4px;
    background: #0b3d6e;
    color: #fff !important;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none;
}

.apply-submit:hover:not(:disabled) {
    background: #f15a22;
}

.apply-submit:disabled {
    opacity: 0.7;
    cursor: wait;
}

.apply-submit--ghost {
    background: #e8eef5;
    color: #0b3d6e !important;
}

.apply-submit--ghost:hover {
    background: #d7e3ef;
    color: #0b3d6e !important;
}

/* Thanks page */
.apply-thanks {
    text-align: center;
    padding-top: 28px;
    padding-bottom: 36px;
}

.apply-thanks-icon {
    font-size: 56px;
    color: #1f9d55;
    line-height: 1;
    margin-bottom: 8px;
}

.apply-thanks-icon.is-waiting {
    color: #d97706;
}

.apply-payment-box {
    max-width: 620px;
    margin: 20px auto;
    padding: 18px;
    text-align: left;
    border: 1px solid #d7dee7;
    border-radius: 8px;
    background: #f8fafc;
}

.apply-payment-box h3 {
    margin: 0 0 14px;
    color: #0b3d6e;
    text-align: center;
    font-size: 16px;
}

.apply-gateway-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
    gap: 10px;
}

.apply-gateway-grid button {
    position: relative;
    display: flex;
    min-height: 96px;
    cursor: pointer;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 7px;
    padding: 12px;
    border: 1px solid #c5d0dc;
    border-radius: 8px;
    background: #fff;
    color: #334;
}

.apply-gateway-grid button:hover:not(:disabled) {
    border-color: #0b3d6e;
    box-shadow: 0 3px 12px rgba(11, 61, 110, 0.12);
}

.apply-gateway-grid button .gateway-logo {
    width: 86px;
    height: 36px;
}

.apply-gateway-grid button small {
    color: #b45309;
}

.apply-ref {
    display: inline-block;
    margin: 8px 0 14px;
    padding: 12px 22px;
    background: #eef5fb;
    border: 2px dashed #0b3d6e;
    border-radius: 8px;
    color: #0b3d6e;
    font-size: 26px;
    font-weight: 800;
    letter-spacing: 1px;
    font-family: Consolas, Monaco, monospace;
}

.apply-meta {
    margin: 4px 0;
    color: #5a6775;
    font-size: 14px;
}

.apply-login-box {
    max-width: 420px;
    margin: 20px auto;
    padding: 16px 18px;
    text-align: left;
    background: #f8fafc;
    border: 1px solid #d7dee7;
    border-radius: 6px;
}

.apply-login-box h3 {
    margin: 0 0 10px;
    color: #0b3d6e;
    font-size: 15px;
}

.apply-login-box p {
    display: flex;
    justify-content: space-between;
    gap: 10px;
    margin: 0 0 6px;
    font-size: 13px;
    color: #445;
}

.apply-login-box p span {
    color: #6b7785;
}

.apply-login-link {
    display: inline-block;
    margin-top: 8px;
    color: #0b3d6e;
    font-weight: 700;
}

.apply-thanks-actions {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 10px;
    margin-top: 22px;
}

@media (max-width: 700px) {
    .apply-heading {
        font-size: 22px;
    }

    .apply-grid {
        grid-template-columns: 1fr;
    }

    .apply-photos {
        grid-template-columns: 1fr;
    }

    .apply-actions {
        flex-direction: column;
        align-items: stretch;
    }

    .apply-submit {
        justify-content: center;
        width: 100%;
    }
}
`;export{n as c};
