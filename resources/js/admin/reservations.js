/**
 * The merged Reservations panel.
 *
 * One row per booking request. The row's stage is derived on the server; this
 * script only wires the existing action endpoints (confirm, reservation status,
 * total, delete, reply, AI draft/brief) and renders the record drawer that
 * replaces the old Inquiries and Reservation Logs views.
 */
document.addEventListener("DOMContentLoaded", function () {
    const csrfToken = () =>
        document.querySelector('meta[name="csrf-token"]')?.getAttribute("content") || "";

    const notify = (message, type = "info") => {
        if (window.vsNotify) {
            window.vsNotify(message, type);
        } else {
            window.alert(message);
        }
    };

    const escHtml = (value) => {
        const div = document.createElement("div");
        div.textContent = value === null || value === undefined ? "" : String(value);
        return div.innerHTML;
    };

    const peso = (value) =>
        value === null || value === undefined || value === ""
            ? "—"
            : "₱" + Number(value).toLocaleString("en-PH", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

    const modalTimers = new WeakMap();

    function openModal(modal) {
        if (!modal) return;
        const timer = modalTimers.get(modal);
        if (timer) window.clearTimeout(timer);
        modalTimers.delete(modal);
        modal.classList.remove("vs-modal--closing");
        if (window.vsModalPrepareOpen) window.vsModalPrepareOpen(modal);
        modal.style.display = "flex";
        modal.classList.add("open");
    }

    function closeModal(modal) {
        if (!modal || modal.classList.contains("vs-modal--closing")) return;

        const reduceMotion = window.matchMedia("(prefers-reduced-motion: reduce)").matches;
        if (reduceMotion) {
            modal.style.display = "none";
            modal.classList.remove("open", "vs-modal--closing");
            return;
        }

        const close = () => {
            modal.style.display = "none";
            modal.classList.remove("open", "vs-modal--closing");
            modalTimers.delete(modal);
        };

        // vsModalCloseAfterFade owns the closing class. Adding it here first makes
        // that helper bail out, leaving a transparent full-viewport overlay that
        // swallows every click on the page.
        if (window.vsModalCloseAfterFade) {
            window.vsModalCloseAfterFade(modal, close);
        } else {
            modal.classList.add("vs-modal--closing");
            close();
        }
    }

    /* ------------------------------------------------------------------
     | Record drawer
     | ------------------------------------------------------------------ */

    const drawer = document.getElementById("recordDrawer");
    const drawerBody = document.getElementById("recordDrawerBody");
    const drawerTitle = document.getElementById("recordDrawerTitle");

    async function openRecord(inquiryId) {
        drawerBody.innerHTML = "Loading…";
        openModal(drawer);

        try {
            const response = await fetch(`/admin/reservations/${inquiryId}/history`, {
                headers: { Accept: "application/json" },
            });
            const data = await response.json();

            if (!response.ok) {
                drawerBody.textContent = data.message || "Could not load this record.";
                return;
            }

            renderRecord(data);
        } catch (error) {
            console.error("Record drawer error:", error);
            drawerBody.textContent = "Could not load this record.";
        }
    }

    function renderRecord(data) {
        const record = data.record;
        const caps = data.capabilities || {};

        drawerTitle.textContent = record.tracking_code ? `Reservation ${record.tracking_code}` : "Reservation record";

        const paymentLine = record.reserve_id
            ? `${peso(record.approved_paid)} paid / ${record.total_amount === null ? "no total agreed" : peso(record.total_amount)}`
            : "No reservation yet";

        const actions = [];

        if (caps.manage && record.reserve_id) {
            actions.push(`
                <form id="recordTotalForm" class="vs-record__total">
                    <label for="recordTotalAmount">Reservation total</label>
                    <div class="vs-record__total-row">
                        <input id="recordTotalAmount" name="total_amount" type="text" inputmode="decimal"
                            value="${escHtml(record.total_amount || "")}" placeholder="e.g. 125000.00">
                        <button type="submit" class="admin-btn admin-btn-primary admin-btn-sm">Save total</button>
                    </div>
                    <p id="recordTotalMessage" class="vs-reservations-note" role="status"></p>
                </form>
            `);
        }

        const menuActions = [];
        if (caps.inquiry && record.email && record.email !== "None") {
            menuActions.push(
                `<button type="button" class="admin-btn admin-btn-ghost admin-btn-sm" id="recordReplyOpen">Reply</button>`
            );
        }
        if (caps.manage && record.reserve_id) {
            menuActions.push(
                `<button type="button" class="admin-btn admin-btn-ghost admin-btn-sm" id="recordBriefOpen">AI Event Brief</button>`,
                `<button type="button" class="admin-btn admin-btn-danger admin-btn-sm" id="recordDeleteOpen">Delete reservation</button>`
            );
        }

        drawerBody.innerHTML = `
            <div class="vs-record">
                <div class="vs-record__header">
                    <div>
                        <h3 class="vs-record__name">${escHtml(record.name)}</h3>
                        <p class="vs-record__contact">${escHtml(record.email)} · ${escHtml(record.contact)}</p>
                    </div>
                    <span class="vs-badge vs-badge--${escHtml(record.stage_variant)}">${escHtml(record.stage_label)}</span>
                </div>

                <dl class="vs-record__grid">
                    <div><dt>Event date</dt><dd>${escHtml(record.date)} · ${escHtml(record.time)}</dd></div>
                    <div><dt>Venue</dt><dd>${escHtml(record.venue)}</dd></div>
                    <div><dt>Event type</dt><dd>${escHtml(record.event_type)}</dd></div>
                    <div><dt>Theme and motif</dt><dd>${escHtml(record.theme_motif)}</dd></div>
                    <div><dt>Payment</dt><dd>${escHtml(paymentLine)}</dd></div>
                    <div><dt>Remaining</dt><dd>${record.remaining === null ? "—" : escHtml(peso(record.remaining))}</dd></div>
                    <div><dt>Inquiry status</dt><dd>${escHtml(record.inquiry_status)}</dd></div>
                    <div><dt>Reservation status</dt><dd>${escHtml(record.reservation_status || "No reservation")}</dd></div>
                </dl>

                <div class="vs-record__message">
                    <h4>Message</h4>
                    <p>${escHtml(record.message)}</p>
                </div>

                ${actions.join("")}
                ${menuActions.length ? `<div class="vs-record__actions">${menuActions.join("")}</div>` : ""}

                <div id="recordBriefOutput" class="vs-record__brief" hidden></div>

                <h4 class="vs-record__history-title">Activity history</h4>
                <ol class="vs-record__timeline">
                    ${(data.events || [])
                        .map(
                            (event) => `
                        <li class="vs-record__event vs-record__event--${escHtml(event.kind)}">
                            <span class="vs-record__event-dot" aria-hidden="true"></span>
                            <div class="vs-record__event-body">
                                <div class="vs-record__event-head">
                                    <strong>${escHtml(event.title)}</strong>
                                    <span class="vs-record__event-time">${escHtml(event.at)}</span>
                                </div>
                                <p class="vs-record__event-detail">${escHtml(event.detail)}</p>
                                <span class="vs-record__event-actor">${escHtml(event.actor)}</span>
                            </div>
                        </li>`
                        )
                        .join("") || `<li class="vs-record__event-empty">No recorded activity yet.</li>`}
                </ol>
            </div>
        `;

        wireDrawer(record, caps);
    }

    function wireDrawer(record, caps) {
        const totalForm = document.getElementById("recordTotalForm");
        if (totalForm) {
            totalForm.addEventListener("submit", async (event) => {
                event.preventDefault();

                const input = document.getElementById("recordTotalAmount");
                const message = document.getElementById("recordTotalMessage");
                const button = totalForm.querySelector("button[type=submit]");
                const resetLoading = button && window.vsSetButtonLoading ? window.vsSetButtonLoading(button, "Saving…") : () => {};

                const send = (confirmFlag) =>
                    fetch(`/admin/reservations/${record.reserve_id}/total`, {
                        method: "PATCH",
                        headers: {
                            "Content-Type": "application/json",
                            Accept: "application/json",
                            "X-CSRF-TOKEN": csrfToken(),
                        },
                        body: JSON.stringify({ total_amount: input.value, confirm: !!confirmFlag }),
                    });

                try {
                    let response = await send(false);
                    let data = await response.json();

                    if (response.status === 409 && data.needs_confirmation) {
                        const approved = window.confirm(
                            data.message || "Approved payments without an amount will be recorded. Continue?"
                        );
                        if (!approved) {
                            if (message) message.textContent = "Cancelled. Nothing was saved.";
                            return;
                        }
                        response = await send(true);
                        data = await response.json();
                    }

                    if (!response.ok || !data.success) {
                        if (message) message.textContent = data.message || "Could not save the total.";
                        notify(data.message || "Could not save the total.", "error");
                        return;
                    }

                    notify("Reservation total saved.", "success");
                    window.location.reload();
                } catch (error) {
                    console.error("Total save error:", error);
                    if (message) message.textContent = "Could not save the total.";
                } finally {
                    resetLoading();
                }
            });
        }

        document.getElementById("recordReplyOpen")?.addEventListener("click", () => {
            openReply(record.inquiry_id, record.email);
        });

        document.getElementById("recordBriefOpen")?.addEventListener("click", async (event) => {
            const button = event.currentTarget;
            const output = document.getElementById("recordBriefOutput");
            const resetLoading = window.vsSetButtonLoading ? window.vsSetButtonLoading(button, "Generating…") : () => {};

            try {
                const response = await fetch(`/admin/reservations/${record.reserve_id}/ai-brief`, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        Accept: "application/json",
                        "X-CSRF-TOKEN": csrfToken(),
                    },
                });
                const data = await response.json();

                if (data.success) {
                    output.hidden = false;
                    output.textContent = data.brief;
                    notify("Event brief generated. Review it before sharing.", "success");
                } else {
                    notify(data.message || "Could not generate the brief.", "error");
                }
            } catch (error) {
                console.error("AI brief error:", error);
                notify("The AI service is unavailable right now.", "error");
            } finally {
                resetLoading();
            }
        });

        document.getElementById("recordDeleteOpen")?.addEventListener("click", () => {
            pendingDelete = { id: record.reserve_id, code: record.tracking_code };
            const message = document.getElementById("recordDeleteMessage");
            message.textContent = `Delete reservation ${record.tracking_code || "#" + record.reserve_id}? The inquiry record stays, and the freed date is offered to the waitlist.`;
            openModal(deleteModal);
        });
    }

    document.getElementById("recordDrawerClose")?.addEventListener("click", () => closeModal(drawer));
    drawer?.addEventListener("click", (event) => {
        if (event.target === drawer) closeModal(drawer);
    });

    /* ------------------------------------------------------------------
     | Row status control (one per record: inquiry or reservation)
     | ------------------------------------------------------------------ */

    const periodModal = document.getElementById("recordPeriodModal");
    let resolvePeriod = null;

    function askPeriod() {
        return new Promise((resolve) => {
            resolvePeriod = resolve;
            document.getElementById("recordPeriodSelect").value = "AM";
            openModal(periodModal);
        });
    }

    function finishPeriod(value) {
        closeModal(periodModal);
        const resolve = resolvePeriod;
        resolvePeriod = null;
        if (resolve) resolve(value);
    }

    document.getElementById("recordPeriodConfirm")?.addEventListener("click", () => {
        const value = (document.getElementById("recordPeriodSelect")?.value || "").toUpperCase();
        finishPeriod(value === "AM" || value === "PM" ? value : null);
    });
    document.getElementById("recordPeriodCancel")?.addEventListener("click", () => finishPeriod(null));

    document.querySelectorAll(".vs-reservations-status").forEach((select) => {
        select.dataset.previous = select.value;
    });

    document.addEventListener("change", async (event) => {
        const select = event.target.closest(".vs-reservations-status");
        if (!select) return;

        const previous = select.dataset.previous || "";
        const newValue = select.value;
        const mode = select.dataset.mode;
        select.disabled = true;
        select.setAttribute("aria-busy", "true");

        const revert = () => {
            select.value = previous;
            select.disabled = false;
            select.removeAttribute("aria-busy");
        };

        try {
            if (mode === "reservation") {
                const response = await fetch(`/admin/reservations/${select.dataset.reserveId}/status`, {
                    method: "PATCH",
                    headers: {
                        "Content-Type": "application/json",
                        Accept: "application/json",
                        "X-CSRF-TOKEN": csrfToken(),
                    },
                    body: JSON.stringify({ status: newValue }),
                });
                const data = await response.json();

                if (!response.ok || !data.success) {
                    notify(data.message || "Could not update the reservation.", "error");
                    revert();
                    return;
                }

                notify("Reservation status updated.", "success");
                window.location.reload();
                return;
            }

            const send = (period) => {
                const body = { status: newValue };
                if (period) body.period = period;

                return fetch(`/admin/inquiries/${select.dataset.inquiryId}/update-status`, {
                    method: "POST",
                    headers: {
                        "Content-Type": "application/json",
                        Accept: "application/json",
                        "X-CSRF-TOKEN": csrfToken(),
                    },
                    body: JSON.stringify(body),
                });
            };

            let response = await send(null);
            let data = await response.json();

            if (response.status === 422 && data.needs_period) {
                const period = await askPeriod();
                if (!period) {
                    revert();
                    return;
                }
                response = await send(period);
                data = await response.json();
            }

            if (!response.ok || !data.success) {
                notify(data.message || "Could not update the inquiry.", "error");
                revert();
                return;
            }

            notify(
                newValue === "Completed" ? "Reservation confirmed." : "Inquiry status updated.",
                "success"
            );
            window.location.reload();
        } catch (error) {
            console.error("Status update error:", error);
            notify("Could not update this record.", "error");
            revert();
        }
    });

    /* ------------------------------------------------------------------
     | Reply + AI draft
     | ------------------------------------------------------------------ */

    const replyModal = document.getElementById("recordReplyModal");
    const replyMessage = document.getElementById("recordReplyMessage");
    const replyStatus = document.getElementById("recordReplyStatus");
    const replySend = document.getElementById("recordReplySend");
    let replyInquiryId = null;
    let replyEmail = null;

    function openReply(inquiryId, email) {
        replyInquiryId = inquiryId;
        replyEmail = email;
        replyMessage.value = "";
        replyStatus.textContent = "";
        replyStatus.className = "vs-reservations-note";
        openModal(replyModal);
    }

    document.getElementById("recordReplyCancel")?.addEventListener("click", () => closeModal(replyModal));
    document.getElementById("recordReplyClose")?.addEventListener("click", () => closeModal(replyModal));

    document.getElementById("recordDraftBtn")?.addEventListener("click", async (event) => {
        if (!replyInquiryId) return;

        const button = event.currentTarget;
        const resetLoading = window.vsSetButtonLoading ? window.vsSetButtonLoading(button, "Generating…") : () => {};
        replyStatus.textContent = "";
        replyStatus.className = "vs-reservations-note";

        try {
            const response = await fetch("/admin/inquiries/draft-reply", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    "X-CSRF-TOKEN": csrfToken(),
                },
                body: JSON.stringify({ inquiry_id: replyInquiryId }),
            });
            const data = await response.json();

            if (data.success) {
                replyMessage.value = data.draft || "";
                replyStatus.textContent = "AI draft ready. Review it before sending.";
                replyStatus.className = "vs-reservations-note vs-reservations-note--success";
            } else {
                replyStatus.textContent = data.message || "Could not generate a draft.";
                replyStatus.className = "vs-reservations-note vs-reservations-note--error";
            }
        } catch (error) {
            console.error("AI draft error:", error);
            replyStatus.textContent = "The AI service is unavailable right now.";
            replyStatus.className = "vs-reservations-note vs-reservations-note--error";
        } finally {
            resetLoading();
        }
    });

    replySend?.addEventListener("click", async () => {
        const message = replyMessage.value.trim();
        if (!message) {
            notify("Please enter a message.", "warning");
            return;
        }

        const resetLoading = window.vsSetButtonLoading ? window.vsSetButtonLoading(replySend, "Sending…") : () => {};

        try {
            const response = await fetch("/admin/send-reply", {
                method: "POST",
                headers: {
                    "Content-Type": "application/json",
                    Accept: "application/json",
                    "X-CSRF-TOKEN": csrfToken(),
                },
                body: JSON.stringify({
                    email: replyEmail,
                    message: message,
                    inquiry_id: replyInquiryId,
                }),
            });
            const data = await response.json();

            if (data.success) {
                notify(data.mail_sent === false ? "Reply saved, but the email could not be sent." : "Reply sent.", "success");
                closeModal(replyModal);
            } else {
                notify(data.message || "Could not send the reply.", "error");
            }
        } catch (error) {
            console.error("Send reply error:", error);
            notify("Could not send the reply.", "error");
        } finally {
            resetLoading();
        }
    });

    /* ------------------------------------------------------------------
     | Delete
     | ------------------------------------------------------------------ */

    const deleteModal = document.getElementById("recordDeleteModal");
    let pendingDelete = null;

    document.getElementById("recordDeleteCancel")?.addEventListener("click", () => closeModal(deleteModal));
    document.getElementById("recordDeleteClose")?.addEventListener("click", () => closeModal(deleteModal));

    document.getElementById("recordDeleteConfirm")?.addEventListener("click", async (event) => {
        if (!pendingDelete) return;

        const button = event.currentTarget;
        const resetLoading = window.vsSetButtonLoading ? window.vsSetButtonLoading(button, "Deleting…") : () => {};

        try {
            const response = await fetch(`/admin/reservations/${pendingDelete.id}`, {
                method: "DELETE",
                headers: { Accept: "application/json", "X-CSRF-TOKEN": csrfToken() },
            });
            const data = await response.json();

            if (!response.ok || data.error) {
                notify(data.message || "Could not delete the reservation.", "error");
                return;
            }

            notify("Reservation deleted. The inquiry record remains.", "success");
            closeModal(deleteModal);
            window.location.reload();
        } catch (error) {
            console.error("Delete error:", error);
            notify("Could not delete the reservation.", "error");
        } finally {
            resetLoading();
        }
    });

    /* ------------------------------------------------------------------
     | Row wiring
     | ------------------------------------------------------------------ */

    document.addEventListener("click", (event) => {
        const openRecordBtn = event.target.closest(".js-open-record");
        if (openRecordBtn) {
            openRecord(openRecordBtn.dataset.inquiryId);
            return;
        }

        const replyBtn = event.target.closest(".js-reply-record");
        if (replyBtn) {
            openReply(replyBtn.dataset.inquiryId, replyBtn.dataset.email);
        }
    });
});
