// Admin Bookings Calendar JavaScript
(function () {
    'use strict';

    const bookings = Array.isArray(window.bookingsData) ? window.bookingsData : [];
    const dayNotesData = Array.isArray(window.dayNotesData) ? window.dayNotesData : [];
    const dayTimeBlocksData = Array.isArray(window.dayTimeBlocksData) ? window.dayTimeBlocksData : [];
    const studiosData = Array.isArray(window.studiosData) ? window.studiosData : [];
    const locationsData = Array.isArray(window.locationsData) ? window.locationsData : [];
    const calendarGrid = document.getElementById('adminCalendarGrid');
    const monthLabel = document.getElementById('calendarMonthYear');
    const prevBtn = document.getElementById('calendarPrevMonth');
    const nextBtn = document.getElementById('calendarNextMonth');
    const todayBtn = document.getElementById('calendarToday');
    const calendarLocationFilter = document.getElementById('calendarLocationFilter');

    const modal = document.getElementById('bookingModal');
    const modalDetails = document.getElementById('bookingDetails');
    const modalActions = document.getElementById('bookingModalActions');
    const dayNoteModal = document.getElementById('dayNoteModal');
    const dayNoteDateLabel = document.getElementById('dayNoteDateLabel');
    const dayNoteText = document.getElementById('dayNoteText');
    const saveDayNoteBtn = document.getElementById('saveDayNoteBtn');
    const dayBlockForBooking = document.getElementById('dayBlockForBooking');
    const dayBlockType = document.getElementById('dayBlockType');
    const dayBlockLocation = document.getElementById('dayBlockLocation');
    const dayBlockStudio = document.getElementById('dayBlockStudio');
    const dayBlockStartTime = document.getElementById('dayBlockStartTime');
    const dayBlockStartTimeHelp = document.getElementById('dayBlockStartTimeHelp');
    const dayBlockDuration = document.getElementById('dayBlockDuration');
    const dayBlockClientName = document.getElementById('dayBlockClientName');
    const dayBlockClientEmail = document.getElementById('dayBlockClientEmail');
    const dayBlockClientPhone = document.getElementById('dayBlockClientPhone');
    const dayTimeBlockList = document.getElementById('dayTimeBlockList');

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    let currentMonth = new Date(today.getFullYear(), today.getMonth(), 1);
    let selectedCalendarLocation = 'all';
    let editingDayNoteDate = '';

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

    function groupDayNotesByDate() {
        const grouped = {};
        dayNotesData.forEach((item) => {
            if (item && item.note_date) {
                grouped[item.note_date] = item;
            }
        });
        return grouped;
    }

    function studioMatchesFilter(studioId) {
        if (selectedCalendarLocation === 'all') {
            return true;
        }

        const studio = studiosData.find((item) => String(item.id) === String(studioId));
        const city = String((studio && studio.city) || '').toLowerCase();

        if (selectedCalendarLocation === 'pretoria') {
            return city.includes('pretoria');
        }
        if (selectedCalendarLocation === 'cape_town') {
            return city.includes('cape town');
        }

        return true;
    }

    function groupDayTimeBlocksByDate() {
        const grouped = {};

        dayTimeBlocksData.forEach((item) => {
            if (!item || !item.block_date || !studioMatchesFilter(item.studio_id)) {
                return;
            }

            if (!grouped[item.block_date]) {
                grouped[item.block_date] = [];
            }
            grouped[item.block_date].push(item);
        });

        Object.keys(grouped).forEach((key) => {
            grouped[key].sort((a, b) => String(a.block_start_time).localeCompare(String(b.block_start_time)));
        });

        return grouped;
    }

    function formatDateLong(dateKey) {
        const date = new Date(`${dateKey}T00:00:00`);
        return date.toLocaleDateString('en-ZA', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        });
    }

    function openDayNoteModal(dateKey) {
        editingDayNoteDate = dateKey;
        const existing = dayNotesData.find((item) => item.note_date === dateKey);
        if (dayNoteDateLabel) {
            dayNoteDateLabel.textContent = formatDateLong(dateKey);
        }
        if (dayNoteText) {
            dayNoteText.value = existing ? String(existing.note_text || '') : '';
        }
        resetDayBlockForm();
        populateDayBlockBookingOptions(dateKey);
        renderDayTimeBlockList(dateKey);
        if (dayNoteModal) {
            dayNoteModal.style.display = 'block';
        }
        if (dayNoteText) {
            dayNoteText.focus();
        }
    }

    function resetDayBlockForm() {
        if (dayBlockForBooking) dayBlockForBooking.value = '';
        if (dayBlockType) dayBlockType.value = 'note';
        if (dayBlockLocation) dayBlockLocation.value = '';
        if (dayBlockStudio) {
            dayBlockStudio.innerHTML = '<option value="">Select location first</option>';
            dayBlockStudio.disabled = true;
        }
        if (dayBlockStartTime) {
            dayBlockStartTime.innerHTML = '<option value="">Select studio first</option>';
            dayBlockStartTime.disabled = true;
        }
        if (dayBlockStartTimeHelp) dayBlockStartTimeHelp.textContent = '';
        if (dayBlockDuration) dayBlockDuration.value = '90';
        if (dayBlockDuration) dayBlockDuration.disabled = false;
        applyDayBlockTypeRules();
        if (dayBlockClientName) dayBlockClientName.value = '';
        if (dayBlockClientEmail) dayBlockClientEmail.value = '';
        if (dayBlockClientPhone) dayBlockClientPhone.value = '';
    }

    function closeDayNoteModal() {
        editingDayNoteDate = '';
        if (dayNoteModal) {
            dayNoteModal.style.display = 'none';
        }
    }

    function formatDuration(minutes) {
        const total = Number(minutes) || 0;
        if (total < 60) {
            return `${total} min`;
        }

        const hours = Math.floor(total / 60);
        const remainder = total % 60;
        if (remainder === 0) {
            return `${hours}h`;
        }

        return `${hours}h ${remainder}m`;
    }

    function applyDayBlockTypeRules() {
        if (!dayBlockDuration) return;
        const type = dayBlockType ? String(dayBlockType.value || '') : '';
        if (type === 'second_fitting') {
            dayBlockDuration.value = '60';
            dayBlockDuration.disabled = true;
        } else {
            dayBlockDuration.disabled = false;
        }
    }

    function formatBlockType(type) {
        switch (String(type || '').toLowerCase()) {
            case 'second_fitting': return 'Second Fitting';
            case 'alterations': return 'Alterations Fitting';
            case 'note': return 'Note';
            default: return 'Note';
        }
    }

    function getBookingsForDate(dateKey) {
        return bookings
            .filter((booking) => booking.booking_date === dateKey && locationMatchesFilter(booking))
            .sort((a, b) => String(a.booking_time).localeCompare(String(b.booking_time)));
    }

    function populateDayBlockBookingOptions(dateKey) {
        if (!dayBlockForBooking) {
            return;
        }

        // List ALL clients (across all bookings, most recent first), not just today's.
        const allBookings = bookings
            .slice()
            .sort((a, b) => {
                const dateCmp = String(b.booking_date).localeCompare(String(a.booking_date));
                if (dateCmp !== 0) return dateCmp;
                return String(b.booking_time).localeCompare(String(a.booking_time));
            });

        dayBlockForBooking.innerHTML = '';

        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = allBookings.length > 0
            ? 'No \u2014 enter new client details below'
            : 'No existing clients \u2014 enter client details below';
        dayBlockForBooking.appendChild(placeholder);

        allBookings.forEach((booking) => {
            const option = document.createElement('option');
            option.value = String(booking.id);
            const dateLabel = booking.booking_date || '';
            option.textContent = `${booking.customer_name} \u2014 ${dateLabel} ${formatTime(booking.booking_time)} (${booking.studio_name})`;
            dayBlockForBooking.appendChild(option);
        });

        dayBlockForBooking.disabled = allBookings.length === 0;
    }

    function findStudioById(studioId) {
        const id = Number(studioId);
        return studiosData.find((s) => Number(s.id) === id) || null;
    }

    function findBookingById(bookingId) {
        const id = Number(bookingId);
        return bookings.find((b) => Number(b.id) === id) || null;
    }

    function populateDayBlockStudios(locationId, selectedStudioId) {
        if (!dayBlockStudio) {
            return;
        }
        const locId = Number(locationId);
        dayBlockStudio.innerHTML = '';
        if (!locId) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = 'Select location first';
            dayBlockStudio.appendChild(opt);
            dayBlockStudio.disabled = true;
            return;
        }

        const studios = studiosData.filter((s) => Number(s.location_id) === locId);
        const placeholder = document.createElement('option');
        placeholder.value = '';
        placeholder.textContent = studios.length > 0 ? 'Select studio' : 'No studios for this location';
        dayBlockStudio.appendChild(placeholder);

        studios.forEach((s) => {
            const opt = document.createElement('option');
            opt.value = String(s.id);
            opt.textContent = s.name;
            dayBlockStudio.appendChild(opt);
        });

        dayBlockStudio.disabled = studios.length === 0;

        if (selectedStudioId && studios.some((s) => Number(s.id) === Number(selectedStudioId))) {
            dayBlockStudio.value = String(selectedStudioId);
        }
    }

    function fetchDayBlockAvailableTimes(studioId, dateKey, preferredTime) {
        if (!dayBlockStartTime) {
            return;
        }

        dayBlockStartTime.innerHTML = '<option value="">Loading times...</option>';
        dayBlockStartTime.disabled = true;
        if (dayBlockStartTimeHelp) dayBlockStartTimeHelp.textContent = '';

        const url = `${window.location.origin}/api/get-available-times.php?studio_id=${encodeURIComponent(studioId)}&date=${encodeURIComponent(dateKey)}`;

        fetch(url, { credentials: 'same-origin' })
            .then((res) => res.json())
            .then((data) => {
                dayBlockStartTime.innerHTML = '';

                if (data && data.error) {
                    const opt = document.createElement('option');
                    opt.value = '';
                    opt.textContent = 'Unavailable';
                    dayBlockStartTime.appendChild(opt);
                    dayBlockStartTime.disabled = true;
                    if (dayBlockStartTimeHelp) dayBlockStartTimeHelp.textContent = String(data.error);
                    return;
                }

                let times = [];
                if (Array.isArray(data)) {
                    times = data.map((row) => {
                        if (row && typeof row === 'object' && 'time' in row) {
                            return row.time;
                        }
                        return row;
                    });
                } else if (data && Array.isArray(data.available_times)) {
                    times = data.available_times;
                }

                if (preferredTime) {
                    const short = preferredTime.length >= 5 ? preferredTime.substring(0, 5) : preferredTime;
                    const inList = times.some((t) => t === preferredTime || (typeof t === 'string' && t.substring(0, 5) === short));
                    if (!inList) {
                        times = [preferredTime].concat(times);
                    }
                }

                if (times.length === 0) {
                    const opt = document.createElement('option');
                    opt.value = '';
                    opt.textContent = 'No available times for this studio/day';
                    dayBlockStartTime.appendChild(opt);
                    dayBlockStartTime.disabled = true;
                    if (dayBlockStartTimeHelp) dayBlockStartTimeHelp.textContent = 'All time slots are already booked or blocked.';
                    return;
                }

                const placeholder = document.createElement('option');
                placeholder.value = '';
                placeholder.textContent = 'Select start time';
                dayBlockStartTime.appendChild(placeholder);

                times.forEach((t) => {
                    const opt = document.createElement('option');
                    opt.value = t;
                    opt.textContent = formatTime(t);
                    dayBlockStartTime.appendChild(opt);
                });

                dayBlockStartTime.disabled = false;

                if (preferredTime) {
                    const matchExact = Array.from(dayBlockStartTime.options).find((o) => o.value === preferredTime);
                    const matchShort = !matchExact ? Array.from(dayBlockStartTime.options).find((o) => o.value && o.value.substring(0, 5) === preferredTime.substring(0, 5)) : null;
                    if (matchExact) dayBlockStartTime.value = matchExact.value;
                    else if (matchShort) dayBlockStartTime.value = matchShort.value;
                }
            })
            .catch(() => {
                dayBlockStartTime.innerHTML = '<option value="">Failed to load times</option>';
                dayBlockStartTime.disabled = true;
                if (dayBlockStartTimeHelp) dayBlockStartTimeHelp.textContent = 'Could not load available times. Please retry.';
            });
    }

    function autofillFromBooking(bookingId) {
        const booking = findBookingById(bookingId);
        if (!booking) {
            return;
        }

        const studio = findStudioById(booking.studio_id);
        const locationId = studio ? studio.location_id : '';

        if (dayBlockLocation && locationId) {
            dayBlockLocation.value = String(locationId);
            populateDayBlockStudios(locationId, booking.studio_id);
        }
        if (dayBlockClientName) dayBlockClientName.value = booking.customer_name || '';
        if (dayBlockClientEmail) dayBlockClientEmail.value = booking.customer_email || '';
        if (dayBlockClientPhone) dayBlockClientPhone.value = booking.customer_phone || '';

        // Refresh available times for the selected studio on the current modal date.
        // Do NOT preselect the original booking time \u2014 admin picks a fresh slot.
        if (booking.studio_id && editingDayNoteDate) {
            fetchDayBlockAvailableTimes(booking.studio_id, editingDayNoteDate, '');
        }
    }


    function renderDayTimeBlockList(dateKey) {
        if (!dayTimeBlockList) {
            return;
        }

        const dayBlocks = dayTimeBlocksData
            .filter((item) => item.block_date === dateKey && studioMatchesFilter(item.studio_id))
            .sort((a, b) => String(a.block_start_time).localeCompare(String(b.block_start_time)));

        if (dayBlocks.length === 0) {
            dayTimeBlockList.innerHTML = '<p class="day-time-block-empty">No booked-out times yet.</p>';
            return;
        }

        dayTimeBlockList.innerHTML = '';
        dayBlocks.forEach((block) => {
            const row = document.createElement('div');
            row.className = 'day-time-block-item';

            row.innerHTML = `
                <div class="day-time-block-item-main">
                    <p><strong>${escapeHtml(formatTime(block.block_start_time))}</strong> - ${escapeHtml(formatDuration(block.duration_minutes))} <span class="day-time-block-type">${escapeHtml(formatBlockType(block.block_type))}</span></p>
                    <p>${escapeHtml(block.blocked_for_name)} (${escapeHtml(block.studio_name || 'Studio')})</p>
                </div>
                <button type="button" class="btn btn-sm btn-delete day-time-block-remove" data-block-id="${escapeHtml(block.id)}">Remove</button>
            `;

            dayTimeBlockList.appendChild(row);
        });

        dayTimeBlockList.querySelectorAll('.day-time-block-remove').forEach((btn) => {
            btn.addEventListener('click', function () {
                deleteDayTimeBlock(this.getAttribute('data-block-id'));
            });
        });
    }

    // Returns a Promise that resolves to true on success, false on a validation/API failure.
    // skipIfEmpty=true: if no block fields are filled in, resolve true without doing anything
    // (used when Save button is clicked and admin only wanted to update the note).
    function addDayTimeBlock(skipIfEmpty) {
        if (!editingDayNoteDate) {
            return Promise.resolve(false);
        }

        const locationId = dayBlockLocation ? String(dayBlockLocation.value || '').trim() : '';
        const studioId = dayBlockStudio ? String(dayBlockStudio.value || '').trim() : '';
        const blockStartTime = dayBlockStartTime ? String(dayBlockStartTime.value || '').trim() : '';
        const durationMinutes = dayBlockDuration ? parseInt(dayBlockDuration.value || '0', 10) : 0;
        const blockedForBookingId = dayBlockForBooking ? String(dayBlockForBooking.value || '').trim() : '';
        const blockType = dayBlockType ? String(dayBlockType.value || 'note').trim() : 'note';
        const clientName = dayBlockClientName ? String(dayBlockClientName.value || '').trim() : '';
        const clientEmail = dayBlockClientEmail ? String(dayBlockClientEmail.value || '').trim() : '';
        const clientPhone = dayBlockClientPhone ? String(dayBlockClientPhone.value || '').trim() : '';

        const hasAnyField = locationId || studioId || blockStartTime || blockedForBookingId || clientName || clientEmail || clientPhone;
        if (skipIfEmpty && !hasAnyField) {
            return Promise.resolve(true);
        }

        if (!locationId) {
            alert('Please select a location for the time block.');
            return Promise.resolve(false);
        }
        if (!studioId) {
            alert('Please select a studio for the time block.');
            return Promise.resolve(false);
        }
        if (!blockStartTime) {
            alert('Please choose an available start time for the time block.');
            return Promise.resolve(false);
        }
        if (!durationMinutes || durationMinutes < 15) {
            alert('Please choose a valid duration for the time block.');
            return Promise.resolve(false);
        }
        if (!clientName) {
            alert('Please enter the client name for the time block.');
            return Promise.resolve(false);
        }

        const body = new URLSearchParams({
            action: 'add_block',
            block_date: editingDayNoteDate,
            location_id: locationId,
            studio_id: studioId,
            block_start_time: blockStartTime,
            duration_minutes: String(durationMinutes),
            blocked_for_booking_id: blockedForBookingId,
            block_type: blockType,
            client_name: clientName,
            client_email: clientEmail,
            client_phone: clientPhone
        });

        return fetch('actions/save-day-note.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: body.toString()
        })
            .then(response => response.json())
            .then((data) => {
                if (!data.success || !data.block) {
                    alert('Error: ' + (data.message || 'Failed to add booked-out time.'));
                    return false;
                }

                dayTimeBlocksData.push(data.block);
                renderDayTimeBlockList(editingDayNoteDate);
                renderCalendar();
                return true;
            })
            .catch(() => {
                alert('An error occurred while adding this booked-out time.');
                return false;
            });
    }

    function deleteDayTimeBlock(blockId) {
        const blockIdInt = Number(blockId);
        if (!Number.isInteger(blockIdInt) || blockIdInt <= 0) {
            return;
        }

        if (!confirm('Remove this booked-out time?')) {
            return;
        }

        const body = new URLSearchParams({
            action: 'delete_block',
            block_id: String(blockIdInt)
        });

        fetch('actions/save-day-note.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: body.toString()
        })
            .then(response => response.json())
            .then((data) => {
                if (!data.success) {
                    alert('Error: ' + (data.message || 'Failed to remove booked-out time.'));
                    return;
                }

                const idx = dayTimeBlocksData.findIndex((item) => Number(item.id) === blockIdInt);
                if (idx >= 0) {
                    dayTimeBlocksData.splice(idx, 1);
                }

                renderDayTimeBlockList(editingDayNoteDate);
                renderCalendar();
            })
            .catch(() => {
                alert('An error occurred while removing this booked-out time.');
            });
    }

    function saveDayNote() {
        if (!editingDayNoteDate || !dayNoteText || !saveDayNoteBtn) {
            return;
        }

        const note = dayNoteText.value.trim();
        saveDayNoteBtn.disabled = true;
        saveDayNoteBtn.textContent = 'Saving...';

        // First add the time block (if any fields filled), then save the note.
        addDayTimeBlock(true).then((blockOk) => {
            if (!blockOk) {
                saveDayNoteBtn.disabled = false;
                saveDayNoteBtn.textContent = 'Save';
                return;
            }

            fetch('actions/save-day-note.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded'
                },
                body: `action=save_note&note_date=${encodeURIComponent(editingDayNoteDate)}&note_text=${encodeURIComponent(note)}`
            })
                .then(response => response.json())
                .then((data) => {
                    if (!data.success) {
                        alert('Error: ' + (data.message || 'Failed to save day note.'));
                        return;
                    }

                    const existingIndex = dayNotesData.findIndex((item) => item.note_date === editingDayNoteDate);

                    if (note === '') {
                        if (existingIndex >= 0) {
                            dayNotesData.splice(existingIndex, 1);
                        }
                    } else if (existingIndex >= 0) {
                        dayNotesData[existingIndex].note_text = note;
                    } else {
                        dayNotesData.push({ note_date: editingDayNoteDate, note_text: note });
                    }

                    closeDayNoteModal();
                    renderCalendar();
                })
                .catch(() => {
                    alert('An error occurred while saving the day note.');
                })
                .finally(() => {
                    saveDayNoteBtn.disabled = false;
                    saveDayNoteBtn.textContent = 'Save';
                });
        });
    }

    function renderCalendar() {
        if (!calendarGrid || !monthLabel) {
            return;
        }

        const bookingsByDate = groupBookingsByDate();
        const dayNotesByDate = groupDayNotesByDate();
        const dayBlocksByDate = groupDayTimeBlocksByDate();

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
            const dayNote = dayNotesByDate[dateKey] || null;
            const dayBlocks = dayBlocksByDate[dateKey] || [];

            const dayCell = document.createElement('div');
            dayCell.className = 'admin-calendar-day';
            if (formatDateKey(today) === dateKey) {
                dayCell.classList.add('is-today');
            }

            const dayNumber = document.createElement('div');
            dayNumber.className = 'admin-calendar-day-number';
            dayNumber.textContent = String(day);

            if ((dayNote && dayNote.note_text) || dayBlocks.length > 0) {
                dayCell.classList.add('has-day-note');
                const noteMarker = document.createElement('span');
                noteMarker.className = 'calendar-day-note-marker';
                noteMarker.setAttribute('aria-label', dayBlocks.length > 0 ? 'Day note and booked-out times exist' : 'Day note exists');
                noteMarker.title = dayBlocks.length > 0 ? 'Day note and booked-out times added' : 'Day note added';
                dayNumber.appendChild(noteMarker);
            }

            dayCell.appendChild(dayNumber);

            const bookingsWrap = document.createElement('div');
            bookingsWrap.className = 'admin-calendar-bookings';

            if (dayNote && dayNote.note_text) {
                const notePreview = document.createElement('button');
                notePreview.type = 'button';
                notePreview.className = 'calendar-day-note-preview';
                notePreview.innerHTML = `<strong>Day note:</strong> ${escapeHtml(dayNote.note_text)}`;
                notePreview.addEventListener('click', function () {
                    openDayNoteModal(dateKey);
                });
                bookingsWrap.appendChild(notePreview);
            }

            dayBookings.forEach((booking) => {
                const chip = document.createElement('button');
                chip.type = 'button';
                const cityClass = String(booking.location_city || '').toLowerCase().includes('cape') ? 'loc-cape-town'
                    : String(booking.location_city || '').toLowerCase().includes('pretoria') ? 'loc-pretoria' : '';
                chip.className = `calendar-booking-chip status-${booking.status} ${cityClass}`.trim();
                chip.innerHTML = `<span>${escapeHtml(formatTime(booking.booking_time))}</span> ${escapeHtml(booking.customer_name)}`;
                chip.addEventListener('click', function () {
                    viewBooking(booking);
                });
                bookingsWrap.appendChild(chip);
            });

            dayBlocks.forEach((block) => {
                const blockChip = document.createElement('button');
                blockChip.type = 'button';
                const typeClass = `type-${String(block.block_type || 'note').toLowerCase()}`;
                blockChip.className = `calendar-blocked-chip ${typeClass}`;
                blockChip.innerHTML = `<span>${escapeHtml(formatTime(block.block_start_time))}</span> ${escapeHtml(formatBlockType(block.block_type))}: ${escapeHtml(block.blocked_for_name)}`;
                blockChip.title = `${formatDuration(block.duration_minutes)} (${block.studio_name || 'Studio'})`;
                blockChip.addEventListener('click', function () {
                    openDayNoteModal(dateKey);
                });
                bookingsWrap.appendChild(blockChip);
            });

            dayCell.appendChild(bookingsWrap);

            const noteBtn = document.createElement('button');
            noteBtn.type = 'button';
            noteBtn.className = 'calendar-day-note-btn';
            noteBtn.textContent = (dayNote || dayBlocks.length > 0) ? 'Edit day planning' : 'Add day planning';
            noteBtn.addEventListener('click', function () {
                openDayNoteModal(dateKey);
            });
            dayCell.appendChild(noteBtn);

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
    window.closeDayNoteModal = closeDayNoteModal;

    if (saveDayNoteBtn) {
        saveDayNoteBtn.addEventListener('click', saveDayNote);
    }

    if (dayBlockForBooking) {
        dayBlockForBooking.addEventListener('change', function () {
            const id = this.value;
            if (id) {
                autofillFromBooking(id);
            }
        });
    }

    if (dayBlockType) {
        dayBlockType.addEventListener('change', applyDayBlockTypeRules);
    }

    if (dayBlockLocation) {
        dayBlockLocation.addEventListener('change', function () {
            populateDayBlockStudios(this.value, '');
            if (dayBlockStartTime) {
                dayBlockStartTime.innerHTML = '<option value="">Select studio first</option>';
                dayBlockStartTime.disabled = true;
            }
            if (dayBlockStartTimeHelp) dayBlockStartTimeHelp.textContent = '';
        });
    }

    if (dayBlockStudio) {
        dayBlockStudio.addEventListener('change', function () {
            const studioId = this.value;
            if (studioId && editingDayNoteDate) {
                fetchDayBlockAvailableTimes(studioId, editingDayNoteDate, '');
            } else if (dayBlockStartTime) {
                dayBlockStartTime.innerHTML = '<option value="">Select studio first</option>';
                dayBlockStartTime.disabled = true;
            }
        });
    }

    window.addEventListener('click', function (event) {
        if (event.target === modal) {
            closeBookingModal();
        }
        if (event.target === addBookingModal) {
            closeAddBookingModal();
        }
        if (event.target === dayNoteModal) {
            closeDayNoteModal();
        }
    });

    // ---- Add Booking ----
    const addBookingModal = document.getElementById('addBookingModal');
    const addBookingForm  = document.getElementById('addBookingForm');
    const openAddBtn      = document.getElementById('openAddBookingBtn');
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
