import 'bootstrap';

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (form.matches('[data-attendance-remove], [data-attendance-restore], [data-attendance-withdraw]')) {
        form.elements.participant_picker_open.value = document.getElementById('participant-picker')?.open ? '1' : '0';
    }
});

const checkInForm = document.getElementById('check-in-form');
if (checkInForm) {
    const pickerForm = document.getElementById('check-in-picker-form');
    const sessionPicker = pickerForm.elements.training_session_id;
    const selectedSessionId = checkInForm.elements.training_session_id.value;
    const pickerButton = pickerForm.querySelector('button[type="submit"]');
    const button = checkInForm.querySelector('button[type="submit"]');
    const withdrawButton = document.querySelector('#check-in-withdraw-form button[type="submit"]');
    const cooldown = checkInForm.querySelector('[data-check-in-cooldown]');
    const withdrawn = checkInForm.dataset.withdrawn === '1';
    const closedNotice = document.getElementById('check-in-closed');
    const serverOffset = Number(checkInForm.dataset.serverNow) - Date.now();
    const opensAt = Number(checkInForm.dataset.opensAt);
    const closesAt = Number(checkInForm.dataset.closesAt);
    const deadline = Date.now() + Number(cooldown.dataset.checkInCooldown) * 1000;
    const updateButton = () => {
        const now = Date.now();
        const serverNow = now + serverOffset;
        const open = serverNow >= opensAt && serverNow <= closesAt;
        const remaining = Math.max(0, Math.ceil((deadline - now) / 1000));
        cooldown.querySelector('[data-check-in-seconds]').textContent = remaining;
        cooldown.hidden = withdrawn || remaining === 0;
        closedNotice.hidden = open;
        const changingSession = sessionPicker.value !== selectedSessionId;
        button.disabled = changingSession || !open || (!withdrawn && (remaining > 0 || checkInForm.dataset.alreadyRecorded === '1'));
        if (withdrawButton) withdrawButton.disabled = changingSession;
    };
    updateButton();
    const timer = setInterval(() => {
        updateButton();
        if (Date.now() + serverOffset > closesAt && Date.now() >= deadline) clearInterval(timer);
    }, 250);
    pickerButton.hidden = true;
    sessionPicker.addEventListener('change', () => {
        updateButton();
        pickerForm.requestSubmit();
    });
    window.addEventListener('pageshow', () => {
        sessionPicker.value = selectedSessionId;
        updateButton();
    });

    const nameInput = document.getElementById('check-in-name');
    if (nameInput) {
        try {
            if (!nameInput.value) nameInput.value = localStorage.getItem('attendeeName') || '';
        } catch {}
        checkInForm.addEventListener('submit', () => {
            try { localStorage.setItem('attendeeName', nameInput.value); } catch {}
        });
    }
}

for (const form of document.querySelectorAll('[data-payment-form]')) {
    const type = form.querySelector('[data-payment-type]');
    const quantityGroup = form.querySelector('[data-payment-quantity]');
    const quantity = quantityGroup.querySelector('input');
    const updateQuantity = () => {
        const carried = type.value === 'carryover';
        quantityGroup.hidden = !carried;
        quantity.disabled = !carried;
        quantity.required = carried;
    };
    type.addEventListener('change', updateQuantity);
    updateQuantity();
}
