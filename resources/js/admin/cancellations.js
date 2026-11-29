document.addEventListener("DOMContentLoaded", () => {
    // Make closeModal globally accessible for inline onclick usage
    window.closeModal = function (modalId) {
        const modal = document.getElementById(modalId);
        if (!modal) return;
        window.vsModalCloseAfterFade(modal, () => {
            modal.style.display = "none";
            modal.classList.remove('open');
        });
    };

    // Open approve modal
    document.querySelectorAll(".btn-approve[data-request-id]").forEach((btn) => {
        btn.addEventListener("click", () => {
            const modal = document.getElementById("approveModal");
            document.getElementById("approveRequestId").value = btn.dataset.requestId;

            // Show the frozen refund determination and reset the decision to
            // "follow the policy" every time the dialog opens.
            const summary = document.getElementById("approveRefundSummary");
            const decision = document.getElementById("approveRefundDecision");
            const eligible = btn.dataset.refundEligible;
            const amount = btn.dataset.refundAmount;
            const version = btn.dataset.refundVersion;

            if (decision) decision.value = "policy";

            // Pending-payment choices are re-fetched from the server on submit.
            const paymentsWrapper = document.getElementById("approvePaymentsWrapper");
            const paymentsContainer = document.getElementById("approvePayments");
            if (paymentsWrapper) paymentsWrapper.hidden = true;
            if (paymentsContainer) paymentsContainer.innerHTML = "";

            if (summary) {
                if (eligible === "") {
                    summary.textContent = "This request was created before the refund policy, so it has no determination.";
                } else if (eligible === "1") {
                    summary.textContent =
                        "Policy: refundable" +
                        (amount ? " — ₱" + amount : "") +
                        (version ? ` (policy ${version}).` : ".");
                } else {
                    summary.textContent =
                        "Policy: non-refundable — the event was within the cutoff when the request was made." +
                        (version ? ` (policy ${version})` : "");
                }
            }

            window.vsModalPrepareOpen(modal);
            modal.style.display = "flex";
            modal.classList.add('open');
        });
    });

    // Open deny modal
    document.querySelectorAll(".btn-deny[data-request-id]").forEach((btn) => {
        btn.addEventListener("click", () => {
            const modal = document.getElementById("denyModal");
            document.getElementById("denyRequestId").value = btn.dataset.requestId;
            window.vsModalPrepareOpen(modal);
            modal.style.display = "flex";
            modal.classList.add('open');
        });
    });

    // Close modals when clicking outside
    window.addEventListener("click", (e) => {
        if (e.target.classList.contains("modal")) {
            window.vsModalCloseAfterFade(e.target, () => {
                e.target.style.display = "none";
                e.target.classList.remove('open');
            });
        }
    });

    // Mirrors App\Support\AuditNote::MIN_LENGTH. A decision needs a reason.
    const MIN_REASON_LENGTH = 5;

    function esc(value) {
        const div = document.createElement("div");
        div.textContent = value === null || value === undefined ? "" : String(value);
        return div.innerHTML;
    }

    // One explicit choice per pending receipt: void it, or leave it for
    // review. The server refuses to approve until every one has a decision.
    function renderPendingPayments(payments) {
        const wrapper = document.getElementById("approvePaymentsWrapper");
        const container = document.getElementById("approvePayments");
        if (!wrapper || !container) return;

        container.innerHTML = payments
            .map(
                (payment) => `
            <div class="vs-approve-payment">
                <div>
                    <strong>${esc(payment.tracking_code || "Payment #" + payment.payment_id)}</strong>
                    <br><small class="vs-none">${esc(payment.payment_type || "")} · ${esc(
                        payment.payment_method || ""
                    )} · ${esc(payment.created_at || "")}</small>
                </div>
                <select data-payment-id="${esc(payment.payment_id)}" aria-label="Decision for payment ${esc(
                        payment.payment_id
                    )}">
                    <option value="">Choose an action…</option>
                    <option value="review">Leave for review</option>
                    <option value="void">Void this receipt</option>
                </select>
            </div>`
            )
            .join("");

        wrapper.hidden = false;
    }

    // null means "not every payment has a choice yet".
    function collectPaymentDecisions() {
        const selects = Array.from(
            document.querySelectorAll("#approvePayments select[data-payment-id]")
        );

        if (!selects.length) return {};

        const decisions = {};
        for (const select of selects) {
            if (!select.value) return null;
            decisions[select.dataset.paymentId] = select.value;
        }

        return decisions;
    }

    // Approve form
    document.getElementById("approveForm").addEventListener("submit", async (e) => {
        e.preventDefault();
        const requestId = document.getElementById("approveRequestId").value;
        const adminNote = document.getElementById("approveNote").value.trim();
        const csrf = document.querySelector('input[name="_token"]').value;

        if (adminNote.length < MIN_REASON_LENGTH) {
            window.showAdminToast(`Add a reason of at least ${MIN_REASON_LENGTH} characters.`, 'error');
            document.getElementById("approveNote").focus();
            return;
        }

        const payload = {
            admin_note: adminNote,
            refund_decision:
                document.getElementById("approveRefundDecision")?.value || "policy",
        };

        // If the first attempt already asked for payment decisions, they have
        // to be complete before anything is sent again.
        const paymentsWrapper = document.getElementById("approvePaymentsWrapper");
        if (paymentsWrapper && !paymentsWrapper.hidden) {
            const decisions = collectPaymentDecisions();
            if (decisions === null) {
                window.showAdminToast(
                    "Choose void or leave for review for every pending payment.",
                    "warning"
                );
                return;
            }
            if (Object.keys(decisions).length) {
                payload.payment_decisions = decisions;
            }
        }

        const resetLoading = window.vsSetButtonLoading(
            e.submitter || e.currentTarget.querySelector('[type="submit"]'),
            'Approving...'
        );

        try {
            const response = await fetch(`/admin/cancellations/${requestId}/approve`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrf,
                },
                body: JSON.stringify(payload),
            });

            const data = await response.json();

            // Receipts still waiting for review: show the choices and stop.
            // Nothing has been changed on the server at this point.
            if (response.status === 409 && data.needs_payment_decisions) {
                renderPendingPayments(data.pending_payments || []);
                window.showAdminToast(
                    data.message ||
                        "Choose what happens to each pending payment before approving.",
                    "warning"
                );
                return;
            }

            if (data.success) {
                if (data.mail_sent === false) {
                    window.showAdminToast('Status saved, but the email to the patron failed to send.', 'warning');
                } else {
                    window.showAdminToast(data.message, 'success');
                }
                setTimeout(() => location.reload(), 1500);
            } else {
                window.showAdminToast(data.message, 'error');
            }
        } catch (err) {
            window.showAdminToast('An error occurred.', 'error');
            console.error(err);
        } finally {
            resetLoading();
        }
    });

    // Deny form
    document.getElementById("denyForm").addEventListener("submit", async (e) => {
        e.preventDefault();
        const requestId = document.getElementById("denyRequestId").value;
        const adminNote = document.getElementById("denyNote").value.trim();

        if (adminNote.length < MIN_REASON_LENGTH) {
            window.showAdminToast(`Add a reason of at least ${MIN_REASON_LENGTH} characters.`, 'error');
            document.getElementById("denyNote").focus();
            return;
        }
        const csrf = document.querySelector('input[name="_token"]').value;
        const resetLoading = window.vsSetButtonLoading(
            e.submitter || e.currentTarget.querySelector('[type="submit"]'),
            'Denying...'
        );

        try {
            const response = await fetch(`/admin/cancellations/${requestId}/deny`, {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrf,
                },
                body: JSON.stringify({ admin_note: adminNote }),
            });

            const data = await response.json();

            if (data.success) {
                if (data.mail_sent === false) {
                    window.showAdminToast('Status saved, but the email to the patron failed to send.', 'warning');
                } else {
                    window.showAdminToast(data.message, 'success');
                }
                setTimeout(() => location.reload(), 1500);
            } else {
                window.showAdminToast(data.message, 'error');
            }
        } catch (err) {
            window.showAdminToast('An error occurred.', 'error');
            console.error(err);
        } finally {
            resetLoading();
        }
    });

    // Close modal buttons
    document.querySelectorAll(".close-btn, .admin-btn-ghost").forEach((btn) => {
        btn.addEventListener("click", () => {
            document.querySelectorAll(".modal").forEach((m) => {
                window.vsModalCloseAfterFade(m, () => {
                    m.style.display = "none";
                    m.classList.remove("open");
                });
            });
        });
    });
});
