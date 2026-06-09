// Admin Bookings Calendar JavaScript
(function () {
    'use strict';

    const bookings = Array.isArray(window.bookingsData) ? window.bookingsData : [];
    const calendarGrid = document.getElementById('adminCalendarGrid');
    const monthLabel = document.getElementById('calendarMonthYear');
    const prevBtn = document.getElementById('calendarPrevMonth');
    const nextBtn = document.getElementById('calendarNextMonth');
    const todayBtn = document.getElementById('calendarToday');
    const calendarLocationFilter = document.getElementById('calendarLocationFilter');

    const modal = document.getElementById('bookingModal');
    const modalDetails = document.getElementById('bookingDetails');
    const modalActions = document.getElementById('bookingModalActions');

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    let currentMonth = new Date(today.getFullYear(), today.getMonth(), 1);
    let selectedCalendarLocation = 'all';

    function escapeHtml(value) {
        if (value === null || value === undefined) {
            return '';
        }
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function formatDateKey(date) {
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function formatTime(timeString) {
        const [h, m] = String(timeString).split(':');
        const date = new Date();
        date.setHours(Number(h || 0), Number(m || 0), 0, 0);
        return date.toLocaleTimeString('en-ZA', { hour: '2-digit', minute: '2-digit' });
    }

    function locationMatchesFilter(booking) {
        if (selectedCalendarLocation === 'all') {
            return true;
        }

        const city = String(booking.location_city || '').toLowerCase();
        if (selectedCalendarLocation === 'pretoria') {
            return city.includes('pretoria');
        }
        if (selectedCalendarLocation === 'cape_town') {
            return city.includes('cape town');
        }

        return true;
    }

    function groupBookingsByDate() {
        const grouped = {};
        bookings.filter(locationMatchesFilter).forEach((booking) => {
            if (!grouped[booking.booking_date]) {
                grouped[booking.booking_date] = [];
            }
            grouped[booking.booking_date].push(booking);
        });

        Object.keys(grouped).forEach((key) => {
            grouped[key].sort((a, b) => String(a.booking_time).localeCompare(String(b.booking_time)));
        });

        return grouped;
    }

    function renderCalendar() {
        if (!calendarGrid || !monthLabel) {
            return;
        }

        const bookingsByDate = groupBookingsByDate();

        const year = currentMonth.getFullYear();
        const month = currentMonth.getMonth();
        const firstDayIndex = new Date(year, month, 1).getDay();
        const daysInMonth = new Date(year, month + 1, 0).getDate();

        monthLabel.textContent = currentMonth.toLocaleDateString('en-ZA', {
            month: 'long',
            year: 'numeric'
        });

        calendarGrid.innerHTML = '';

        for (let i = 0; i < firstDayIndex; i++) {
            const emptyCell = document.createElement('div');
            emptyCell.className = 'admin-calendar-day is-empty';
            calendarGrid.appendChild(emptyCell);
        }

        for (let day = 1; day <= daysInMonth; day++) {
            const date = new Date(year, month, day);
            date.setHours(0, 0, 0, 0);
            const dateKey = formatDateKey(date);
            const dayBookings = bookingsByDate[dateKey] || [];

            const dayCell = document.createElement('div');
            dayCell.className = 'admin-calendar-day';
            if (formatDateKey(today) === dateKey) {
                dayCell.classList.add('is-today');
            }

            const dayNumber = document.createElement('div');
            dayNumber.className = 'admin-calendar-day-number';
            dayNumber.textContent = String(day);
            dayCell.appendChild(dayNumber);

            const bookingsWrap = document.createElement('div');
            bookingsWrap.className = 'admin-calendar-bookings';

            dayBookings.forEach((booking) => {
                const chip = document.createElement('button');
                chip.type = 'button';
                chip.className = `calendar-booking-chip status-${booking.status}`;
                chip.innerHTML = `<span>${escapeHtml(formatTime(booking.booking_time))}</span> ${escapeHtml(booking.customer_name)}`;
                chip.addEventListener('click', function () {
                    viewBooking(booking);
                });
                bookingsWrap.appendChild(chip);
            });

            dayCell.appendChild(bookingsWrap);
            calendarGrid.appendChild(dayCell);
        }
    }

    function closeBookingModal() {
        modal.style.display = 'none';
    }

    function renderViewMode(booking) {
        modalDetails.innerHTML = `
            <div class="booking-detail-grid">
                <div class="detail-section">
                    <h3>Customer Information</h3>
                    <p><strong>Name:</strong> ${escapeHtml(booking.customer_name)}</p>
                    <p><strong>Email:</strong> ${escapeHtml(booking.customer_email)}</p>
                    <p><strong>Phone:</strong> ${escapeHtml(booking.customer_phone)}</p>
                    <p><strong>Located In:</strong> ${escapeHtml(booking.customer_location || 'Not provided')}</p>
                    <p><strong>Wedding Date:</strong> ${booking.wedding_date ? new Date(booking.wedding_date).toLocaleDateString('en-ZA', { year: 'numeric', month: 'long', day: 'numeric' }) : 'Not provided'}</p>
                    <p><strong>Dress Size (SA):</strong> ${escapeHtml(booking.standard_dress_size || 'Not provided')}</p>
                    <p><strong>Tried Dresses Before:</strong> ${booking.tried_on_dresses_before ? escapeHtml(String(booking.tried_on_dresses_before).charAt(0).toUpperCase() + String(booking.tried_on_dresses_before).slice(1)) : 'Not provided'}</p>
                    ${Number(booking.number_of_guests) > 0 ? `<p><strong>Guests:</strong> ${Number(booking.number_of_guests)}</p>` : '<p><strong>Guests:</strong> None</p>'}
                    ${booking.how_did_you_hear ? `<p><strong>Heard From:</strong> ${escapeHtml(booking.how_did_you_hear)}</p>` : ''}
                </div>

                <div class="detail-section">
                    <h3>Appointment Details</h3>
                    <p><strong>Reference:</strong> #${String(booking.id).padStart(6, '0')}</p>
                    <p><strong>Location:</strong> ${escapeHtml(booking.location_name)} - ${escapeHtml(booking.location_city)}</p>
                    <p><strong>Studio:</strong> ${escapeHtml(booking.studio_name)}</p>
                    <p><strong>Date:</strong> ${new Date(booking.booking_date).toLocaleDateString('en-ZA', { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' })}</p>
                    <p><strong>Time:</strong> ${escapeHtml(formatTime(booking.booking_time))}</p>
                    <p><strong>Duration:</strong> ${escapeHtml(booking.duration)} minutes</p>
                </div>

                <div class="detail-section">
                    <h3>Payment Information</h3>
                    <p><strong>Price:</strong> R${Number(booking.price).toFixed(2)}</p>
                    <p><strong>Method:</strong> ${escapeHtml(String(booking.payment_method).charAt(0).toUpperCase() + String(booking.payment_method).slice(1))}</p>
                    <p><strong>Payment Status:</strong> <span class="status-badge status-${escapeHtml(booking.payment_status)}">${escapeHtml(String(booking.payment_status).charAt(0).toUpperCase() + String(booking.payment_status).slice(1))}</span></p>
                    <p><strong>Booking Status:</strong> <span class="status-badge status-${escapeHtml(booking.status)}">${escapeHtml(String(booking.status).charAt(0).toUpperCase() + String(booking.status).slice(1))}</span></p>
                </div>

                <div class="detail-section full-width">
                    <h3>Booking Notes</h3>
                    <p>${booking.notes ? escapeHtml(booking.notes).replace(/\n/g, '<br>') : 'No notes yet.'}</p>
                </div>

                <div class="detail-section full-width">
                    <h3>Add Admin Note</h3>
                    <div class="form-group" style="margin-bottom: 0;">
                        <textarea id="quick_add_note" class="quick-note-textarea" rows="3" placeholder="Type a note for this booking..."></textarea>
                    </div>
                </div>
            </div>
        `;

        modalActions.innerHTML = `
            <button type="button" class="btn btn-secondary" id="editBookingBtn">Edit</button>
            <button type="button" class="btn btn-primary" id="addNoteBtn">Add Note</button>
            ${booking.status !== 'cancelled' ? '<button type="button" class="btn btn-delete" id="cancelBookingBtn">Cancel Booking</button>' : ''}
            <button type="button" class="btn btn-primary" id="closeBookingBtn">Close</button>
        `;

        const closeBtn = document.getElementById('closeBookingBtn');
        if (closeBtn) {
            closeBtn.addEventListener('click', closeBookingModal);
        }

        const editBtn = document.getElementById('editBookingBtn');
        if (editBtn) {
            editBtn.addEventListener('click', function () {
                renderEditMode(booking);
            });
        }

        const addNoteBtn = document.getElementById('addNoteBtn');
        if (addNoteBtn) {
            addNoteBtn.addEventListener('click', function () {
                const noteInput = document.getElementById('quick_add_note');
                const noteText = noteInput ? noteInput.value.trim() : '';

                if (!noteText) {
                    alert('Please enter a note before saving.');
                    return;
                }

                addBookingNote(booking.id, noteText);
            });
        }

        const cancelBtn = document.getElementById('cancelBookingBtn');
        if (cancelBtn) {
            cancelBtn.addEventListener('click', function () {
                updateBookingStatus(booking.id, 'cancelled');
            });
        }
    }

    function renderEditMode(booking) {
        modalDetails.innerHTML = `
            <form id="editBookingForm" class="edit-booking-form">
                <input type="hidden" name="booking_id" value="${escapeHtml(booking.id)}">
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_booking_date">Date</label>
                        <input type="date" id="edit_booking_date" name="booking_date" value="${escapeHtml(booking.booking_date)}" required>
                    </div>
                    <div class="form-group">
                        <label for="edit_booking_time">Time</label>
                        <input type="time" id="edit_booking_time" name="booking_time" value="${escapeHtml(String(booking.booking_time).substring(0, 5))}" required>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit_status">Booking Status</label>
                        <select id="edit_status" name="status" required>
                            <option value="pending" ${booking.status === 'pending' ? 'selected' : ''}>Pending</option>
                            <option value="confirmed" ${booking.status === 'confirmed' ? 'selected' : ''}>Confirmed</option>
                            <option value="cancelled" ${booking.status === 'cancelled' ? 'selected' : ''}>Cancelled</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="edit_payment_status">Payment Status</label>
                        <select id="edit_payment_status" name="payment_status" required>
                            <option value="pending" ${booking.payment_status === 'pending' ? 'selected' : ''}>Pending</option>
                            <option value="paid" ${booking.payment_status === 'paid' ? 'selected' : ''}>Paid</option>
                            <option value="failed" ${booking.payment_status === 'failed' ? 'selected' : ''}>Failed</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="edit_notes">Notes</label>
                    <textarea id="edit_notes" name="notes" rows="4">${escapeHtml(booking.notes || '')}</textarea>
                </div>
            </form>
        `;

        modalActions.innerHTML = `
            <button type="button" class="btn btn-secondary" id="backToViewBtn">Back</button>
            <button type="button" class="btn btn-primary" id="saveBookingBtn">Save Changes</button>
        `;

        document.getElementById('backToViewBtn').addEventListener('click', function () {
            renderViewMode(booking);
        });

        document.getElementById('saveBookingBtn').addEventListener('click', function () {
            const form = document.getElementById('editBookingForm');
            if (!form) {
                return;
            }

            const formData = new FormData(form);

            fetch('actions/update-booking.php', {
                method: 'POST',
                body: formData
            })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Booking updated successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                    }
                })
                .catch(() => {
                    alert('An error occurred. Please try again.');
                });
        });
    }

    function viewBooking(booking) {
        renderViewMode(booking);
        modal.style.display = 'block';
    }

    function updateBookingStatus(bookingId, status) {
        const confirmMsg = status === 'cancelled'
            ? 'Are you sure you want to cancel this booking?'
            : 'Confirm this booking?';

        if (!confirm(confirmMsg)) {
            return;
        }

        fetch('actions/update-booking-status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: `booking_id=${encodeURIComponent(bookingId)}&status=${encodeURIComponent(status)}`
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Booking status updated successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(() => {
                alert('An error occurred. Please try again.');
            });
    }

    function addBookingNote(bookingId, note) {
        fetch('actions/add-booking-note.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: `booking_id=${encodeURIComponent(bookingId)}&note=${encodeURIComponent(note)}`
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Note added successfully!');
                    location.reload();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(() => {
                alert('An error occurred while saving the note.');
            });
    }

    if (prevBtn) {
        prevBtn.addEventListener('click', function () {
            currentMonth = new Date(currentMonth.getFullYear(), currentMonth.getMonth() - 1, 1);
            renderCalendar();
        });
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', function () {
            currentMonth = new Date(currentMonth.getFullYear(), currentMonth.getMonth() + 1, 1);
            renderCalendar();
        });
    }

    if (todayBtn) {
        todayBtn.addEventListener('click', function () {
            currentMonth = new Date(today.getFullYear(), today.getMonth(), 1);
            renderCalendar();
        });
    }

    if (calendarLocationFilter) {
        calendarLocationFilter.addEventListener('change', function () {
            selectedCalendarLocation = this.value || 'all';
            renderCalendar();
        });
    }

    window.closeBookingModal = closeBookingModal;

    window.addEventListener('click', function (event) {
        if (event.target === modal) {
            closeBookingModal();
        }
        if (event.target === addBookingModal) {
            closeAddBookingModal();
        }
    });

    // ---- Add Booking ----
    const addBookingModal = document.getElementById('addBookingModal');
    const addBookingForm  = document.getElementById('addBookingForm');
    const openAddBtn      = document.getElementById('openAddBookingBtn');
    const studiosData     = Array.isArray(window.studiosData) ? window.studiosData : [];

    function openAddBookingModal() {
        if (addBookingForm) addBookingForm.reset();
        populateStudios('');
        if (addBookingModal) addBookingModal.style.display = 'block';
    }

    function closeAddBookingModal() {
        if (addBookingModal) addBookingModal.style.display = 'none';
    }

    function populateStudios(locationId) {
        const studioSelect = document.getElementById('ab_studio');
        if (!studioSelect) return;
        studioSelect.innerHTML = '<option value="">Select studio</option>';
        const filtered = locationId
            ? studiosData.filter(s => String(s.location_id) === String(locationId))
            : [];
        filtered.forEach(s => {
            const opt = document.createElement('option');
            opt.value = s.id;
            opt.textContent = s.name;
            studioSelect.appendChild(opt);
        });
        if (!locationId) {
            studioSelect.innerHTML = '<option value="">Select location first</option>';
        }
    }

    const abLocation = document.getElementById('ab_location');
    if (abLocation) {
        abLocation.addEventListener('change', function () {
            populateStudios(this.value);
        });
    }

    if (openAddBtn) {
        openAddBtn.addEventListener('click', openAddBookingModal);
    }

    if (addBookingForm) {
        addBookingForm.addEventListener('submit', function (e) {
            e.preventDefault();
            const submitBtn = this.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Saving...';

            fetch('actions/add-booking.php', {
                method: 'POST',
                body: new FormData(this)
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        alert('Booking created successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                        submitBtn.disabled = false;
                        submitBtn.textContent = 'Save Booking';
                    }
                })
                .catch(() => {
                    alert('An error occurred. Please try again.');
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Save Booking';
                });
        });
    }

    window.closeAddBookingModal = closeAddBookingModal;
    // ---- End Add Booking ----

    renderCalendar();
})();
