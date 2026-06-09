<?php
require_once '../config/database.php';
$pageTitle = 'Book Appointment';

// Fetch locations from database
$conn = getDBConnection();
$locationsResult = $conn->query("SELECT id, name, city FROM locations ORDER BY city");
$locations = [];
while ($row = $locationsResult->fetch_assoc()) {
    $locations[] = $row;
}
$conn->close();

include '../includes/header.php';
?>

<section class="page-header">
    <div class="container">
        <h1>Book Your Appointment</h1>
        <p class="subtitle">Begin Your Journey to Finding The One</p>
    </div>
</section>

<section class="booking-content">
    <div class="container">
        <div class="booking-info">
            <div class="info-cards">
                <div class="info-card-small">
                    <strong>Duration:</strong> 1 Hour 20 Minutes
                </div>
                <div class="info-card-small">
                    <strong>Price:</strong> R550.00
                </div>
                <div class="info-card-small">
                    <strong>Payment:</strong> PayFast or PayPal
                </div>
            </div>
        </div>

        <!-- Step Progress Indicator -->
        <div class="booking-steps-indicator">
            <div class="step-indicator-item active" id="stepIndicator1">
                <div class="step-circle">1</div>
                <div class="step-label">Location &amp; Studio</div>
            </div>
            <div class="step-connector" id="connector1"></div>
            <div class="step-indicator-item" id="stepIndicator2">
                <div class="step-circle">2</div>
                <div class="step-label">Your Info</div>
            </div>
            <div class="step-connector" id="connector2"></div>
            <div class="step-indicator-item" id="stepIndicator3">
                <div class="step-circle">3</div>
                <div class="step-label">Date &amp; Time</div>
            </div>
            <div class="step-connector" id="connector3"></div>
            <div class="step-indicator-item" id="stepIndicator4">
                <div class="step-circle">4</div>
                <div class="step-label">Payment</div>
            </div>
        </div>

        <div class="booking-form-wrapper">
            <form id="bookingForm" class="booking-form">
                <!-- STEP 2: Your Information -->
                <div class="booking-step" data-step="2">
                <div class="form-section">
                    <h2>Your Information</h2>
                    <div class="booking-selection-summary" id="bookingSelectionSummary" aria-live="polite">
                        <div class="booking-selection-item">
                            <span class="booking-selection-label">Selected location</span>
                            <strong id="selectedLocationDisplay">Not selected</strong>
                        </div>
                        <div class="booking-selection-item">
                            <span class="booking-selection-label">Selected studio</span>
                            <strong id="selectedStudioDisplay">Not selected</strong>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="customer_name">Full Name *</label>
                            <input type="text" id="customer_name" name="customer_name" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="customer_email">Email Address *</label>
                            <input type="email" id="customer_email" name="customer_email" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="customer_phone">Phone Number *</label>
                            <input type="tel" id="customer_phone" name="customer_phone" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="customer_location">Where are you located? *</label>
                            <input type="text" id="customer_location" name="customer_location" placeholder="City or suburb" required>
                        </div>

                        <div class="form-group">
                            <label for="wedding_date_input">Your Wedding Date *</label>
                            <input type="date" id="wedding_date_input" name="wedding_date" required>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="standard_dress_size">Standard Dress Size (SA) *</label>
                            <select id="standard_dress_size" name="standard_dress_size" required>
                                <option value="">Select size</option>
                                <option value="6">6</option>
                                <option value="8">8</option>
                                <option value="10">10</option>
                                <option value="12">12</option>
                                <option value="14">14</option>
                                <option value="16">16</option>
                                <option value="18">18</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="tried_on_dresses_before">Have you tried on wedding dresses before? *</label>
                            <select id="tried_on_dresses_before" name="tried_on_dresses_before" required>
                                <option value="">Select an option</option>
                                <option value="yes">Yes</option>
                                <option value="no">No</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="number_of_guests">Number of Guests</label>
                            <select id="number_of_guests" name="number_of_guests">
                                <option value="0">Just Me</option>
                                <option value="1">1 Guest</option>
                                <option value="2">2 Guests</option>
                                <option value="3">3 Guests (R650)</option>
                                <option value="4">4 Guests (R750)</option>
                            </select>
                            <small class="form-help">Bring friends or family! Note: 3 guests = R650, 4 guests = R750</small>
                        </div>

                        <div class="form-group">
                            <label for="how_did_you_hear">How Did You Hear About Us?</label>
                            <select id="how_did_you_hear" name="how_did_you_hear">
                                <option value="">Select an option</option>
                                <option value="Magazine/Blog">AI</option>
                                <option value="Google Search">Google Search</option>
                                <option value="Social Media (Instagram)">Social Media (Instagram)</option>
                                <option value="Social Media (Facebook)">Social Media (Facebook)</option>
                                <option value="Social Media (TikTok)">Social Media (TikTok)</option>
                                <option value="Friend or Family Referral">Friend or Family Referral</option>
                                <option value="Wedding Planner">Wedding Planner</option>
                                <option value="Wedding Expo/Fair">Wedding Expo/Fair</option>
                                <option value="Magazine/Blog">Magazine/Blog</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="budget">What is your budget? *</label>
                            <select id="budget" name="budget" required>
                                <option value="">Select your budget</option>
                                <option value="R28 000 - R35 000 New Orders &amp; Rental">R28 000 - R35 000 New Orders &amp; Rental</option>
                                <option value="R35 000 - R45 000 New Orders">R35 000 - R45 000 New Orders</option>
                                <option value="R45 000 - R55 000 New Orders">R45 000 - R55 000 New Orders</option>
                                <option value="R55 000 - R65 000 New Orders">R55 000 - R65 000 New Orders</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="step-nav">
                    <button type="button" class="btn btn-secondary" id="backStep2">&larr; Back</button>
                    <button type="button" class="btn btn-primary" id="nextStep2">Next &rarr;</button>
                </div>
                </div><!-- end step 1 -->

                <!-- STEP 1: Location & Studio -->
                <div class="booking-step active" data-step="1">
                <div class="form-section">
                    <h2>Select Your Location &amp; Studio</h2>
                    <p class="section-subtitle">Choose the location closest to you</p>
                    
                    <div class="location-cards">
                        <?php foreach ($locations as $location): ?>
                            <div class="location-card" data-location-id="<?php echo $location['id']; ?>" data-location-city="<?php echo htmlspecialchars($location['city'], ENT_QUOTES); ?>" data-location-name="<?php echo htmlspecialchars($location['name'], ENT_QUOTES); ?>">
                                <div class="location-image">
                                    <?php if (stripos($location['city'], 'pretoria') !== false): ?>
                                        <img src="<?php echo SITE_URL; ?>/assets/images/tree.png" alt="Pretoria location">
                                    <?php else: ?>
                                        <img src="<?php echo SITE_URL; ?>/assets/images/mountain.jpg" alt="Cape Town location">
                                    <?php endif; ?>
                                </div>
                                <div class="location-info">
                                    <h3><?php echo htmlspecialchars($location['city']); ?></h3>
                                    <p><?php echo htmlspecialchars($location['name']); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Hidden input to store selected location -->
                    <input type="hidden" id="location" name="location" required>
                    
                    <!-- Studio selection (will be shown/hidden based on location) -->
                    <div id="studioSelection" class="form-group" style="display: none; margin-top: 1.5rem;">
                        <label>Select Studio *</label>
                        <div id="studioCards" class="studio-cards"></div>
                        <input type="hidden" id="studio" name="studio" required>
                    </div>
                </div>
                <div class="step-nav">
                    <span></span>
                    <button type="button" class="btn btn-primary" id="nextStep1">Next &rarr;</button>
                </div>
                </div><!-- end step 2 -->

                <!-- STEP 3: Date & Time -->
                <div class="booking-step" data-step="3">
                <div class="form-section">
                    <h2>Select Date &amp; Time</h2>
                    <div class="booking-selection-summary booking-selection-summary--single" aria-live="polite">
                        <div class="booking-selection-item">
                            <span class="booking-selection-label">Booking for</span>
                            <strong id="selectedCustomerNameDisplay">Not provided</strong>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Preferred Date *</label>
                        <div class="booking-calendar" id="bookingCalendar">
                            <div class="calendar-header">
                                <button type="button" class="calendar-nav" id="calendarPrev" aria-label="Previous month">&lsaquo;</button>
                                <h3 id="calendarMonthLabel">Month Year</h3>
                                <button type="button" class="calendar-nav" id="calendarNext" aria-label="Next month">&rsaquo;</button>
                            </div>
                            <div class="calendar-weekdays">
                                <span>Sun</span>
                                <span>Mon</span>
                                <span>Tue</span>
                                <span>Wed</span>
                                <span>Thu</span>
                                <span>Fri</span>
                                <span>Sat</span>
                            </div>
                            <div class="calendar-days" id="calendarDays"></div>
                            <p class="calendar-selected-date" id="selectedDateText">No date selected</p>
                        </div>
                        <input type="hidden" id="booking_date" name="booking_date" required>
                    </div>
                    
                    <div class="time-slots-container" id="timeSlotsContainer">
                        <p class="time-slots-message">Please select a studio and date to view available time slots</p>
                    </div>
                    
                    <!-- Hidden input to store selected time -->
                    <input type="hidden" id="booking_time" name="booking_time">
                </div>
                <div class="step-nav">
                    <button type="button" class="btn btn-secondary" id="backStep3">&larr; Back</button>
                    <button type="button" class="btn btn-primary" id="nextStep3">Next &rarr;</button>
                </div>
                </div><!-- end step 3 -->

                <!-- STEP 4: Payment & Notes -->
                <div class="booking-step" data-step="4">
                <div class="form-section">
                    <h2>Payment Method</h2>
                    <div class="payment-methods">
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="payfast" required>
                            <div class="payment-card">
                                <strong>PayFast - Pay Online</strong>
                                <p>Secure online payment via PayFast (Credit/Debit Card, EFT)</p>
                            </div>
                        </label>
                        
                        <label class="payment-option">
                            <input type="radio" name="payment_method" value="paypal" required>
                            <div class="payment-card">
                                <strong>PayPal</strong>
                                <p>Pay securely with your PayPal account or credit/debit card</p>
                            </div>
                        </label>
                    </div>
                    <div class="form-group" style="margin-top: 2rem;">
                        <label for="notes">Special Requests or Notes (Optional)</label>
                        <textarea id="notes" name="notes" rows="4" placeholder="Any specific styles you're interested in, dietary requirements for refreshments, etc."></textarea>
                    </div>
                </div>
                <div class="form-actions step-nav">
                    <button type="button" class="btn btn-secondary" id="backStep4">&larr; Back</button>
                    <div class="booking-total">
                        <span>Total:</span>
                        <strong id="bookingTotalPrice">R550.00</strong>
                    </div>
                    <button type="submit" class="btn btn-primary btn-large" id="submitBookingBtn" disabled>Complete Booking</button>
                </div>
                </div><!-- end step 4 -->
            </form>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {

    // ---- Multi-step navigation ----
    let currentStep = 1;
    const totalSteps = 4;

    function goToStep(step) {
        document.querySelector(`.booking-step[data-step="${currentStep}"]`).classList.remove('active');
        document.getElementById(`stepIndicator${currentStep}`).classList.remove('active');
        currentStep = step;
        document.querySelector(`.booking-step[data-step="${currentStep}"]`).classList.add('active');
        document.getElementById(`stepIndicator${currentStep}`).classList.add('active');
        for (let i = 1; i <= totalSteps; i++) {
            const ind = document.getElementById(`stepIndicator${i}`);
            if (i < currentStep) ind.classList.add('completed'); else ind.classList.remove('completed');
            const conn = document.getElementById(`connector${i}`);
            if (conn) conn.classList.toggle('completed', i < currentStep);
        }
        document.querySelector('.booking-steps-indicator').scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    function validateStep(step) {
        if (step === 1) {
            if (!locationInput.value) { alert('Please select a location.'); return false; }
            if (!studioInput.value) { alert('Please select a studio.'); return false; }
            return true;
        }
        if (step === 2) {
            const ids = ['customer_name','customer_email','customer_phone','customer_location','wedding_date_input','standard_dress_size','tried_on_dresses_before','budget'];
            for (const id of ids) {
                const el = document.getElementById(id);
                if (!el.value.trim()) { el.focus(); el.reportValidity(); return false; }
            }
            const email = document.getElementById('customer_email');
            if (!email.checkValidity()) { email.reportValidity(); return false; }
            return true;
        }
        if (step === 3) {
            if (!dateInput.value) { alert('Please select a date.'); return false; }
            if (!document.getElementById('booking_time').value) { alert('Please select a time slot.'); return false; }
            return true;
        }
        return true;
    }

    document.getElementById('nextStep1').addEventListener('click', function() { if (validateStep(1)) goToStep(2); });
    document.getElementById('backStep2').addEventListener('click', function() { goToStep(1); });
    document.getElementById('nextStep2').addEventListener('click', function() { if (validateStep(2)) goToStep(3); });
    document.getElementById('backStep3').addEventListener('click', function() { goToStep(2); });
    document.getElementById('nextStep3').addEventListener('click', function() { if (validateStep(3)) goToStep(4); });
    document.getElementById('backStep4').addEventListener('click', function() { goToStep(3); });
    // ---- End multi-step navigation ----

    // ---- Submit button readiness check ----
    const submitBtn = document.getElementById('submitBookingBtn');

    function isStep1Complete() {
        const ids = ['customer_name','customer_email','customer_phone','customer_location','wedding_date_input','standard_dress_size','tried_on_dresses_before','budget'];
        return ids.every(id => {
            const el = document.getElementById(id);
            return el && el.value.trim() !== '';
        }) && document.getElementById('customer_email').checkValidity();
    }

    function checkSubmitReady() {
        const step1Ok = isStep1Complete();
        const step2Ok = !!(locationInput.value && studioInput.value);
        const step3Ok = !!(dateInput.value && document.getElementById('booking_time').value);
        const step4Ok = !!document.querySelector('input[name="payment_method"]:checked');
        submitBtn.disabled = !(step1Ok && step2Ok && step3Ok && step4Ok);
    }

    // Watch step 1 text/select fields
    ['customer_name','customer_email','customer_phone','customer_location','wedding_date_input','standard_dress_size','tried_on_dresses_before','budget'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.addEventListener('input', checkSubmitReady);
        if (el) el.addEventListener('change', checkSubmitReady);
    });

    // Watch payment method radio buttons
    document.querySelectorAll('input[name="payment_method"]').forEach(radio => {
        radio.addEventListener('change', checkSubmitReady);
    });
    // ---- End submit readiness check ----

    // ---- Dynamic price based on guest count ----
    const totalPriceElement = document.getElementById('bookingTotalPrice');
    const guestSelect = document.getElementById('number_of_guests');
    const basePrice = 550.00;

    function updateTotalPrice() {
        let price = basePrice;
        const guestCount = parseInt(guestSelect.value, 10) || 0;
        
        if (guestCount === 3) {
            price = 650.00;
        } else if (guestCount === 4) {
            price = 750.00;
        }
        
        if (totalPriceElement) {
            totalPriceElement.textContent = 'R' + price.toFixed(2);
        }
    }

    if (guestSelect) {
        guestSelect.addEventListener('change', updateTotalPrice);
    }
    // ---- End dynamic price ----

    const locationInput = document.getElementById('location');
    const studioInput = document.getElementById('studio');
    const studioSelection = document.getElementById('studioSelection');
    const studioCardsContainer = document.getElementById('studioCards');
    const dateInput = document.getElementById('booking_date');
    const calendarDays = document.getElementById('calendarDays');
    const calendarMonthLabel = document.getElementById('calendarMonthLabel');
    const selectedDateText = document.getElementById('selectedDateText');
    const calendarPrev = document.getElementById('calendarPrev');
    const calendarNext = document.getElementById('calendarNext');
    const bookingForm = document.getElementById('bookingForm');
    const locationCards = document.querySelectorAll('.location-card');
    const customerNameInput = document.getElementById('customer_name');
    const selectedLocationDisplay = document.getElementById('selectedLocationDisplay');
    const selectedStudioDisplay = document.getElementById('selectedStudioDisplay');
    const selectedCustomerNameDisplay = document.getElementById('selectedCustomerNameDisplay');
    const PRETORIA_STUDIO_B_NAME = 'pretoria studio b';
    let selectedLocationLabel = '';
    let selectedStudioName = '';

    const today = new Date();
    today.setHours(0, 0, 0, 0);

    const minBookingDate = new Date(today);
    minBookingDate.setDate(minBookingDate.getDate() + 1);

    let currentMonth = new Date(minBookingDate.getFullYear(), minBookingDate.getMonth(), 1);

    // ---- SA public holidays ----
    function getEasterSunday(year) {
        // Anonymous Gregorian algorithm
        const a = year % 19;
        const b = Math.floor(year / 100);
        const c = year % 100;
        const d = Math.floor(b / 4);
        const e = b % 4;
        const f = Math.floor((b + 8) / 25);
        const g = Math.floor((b - f + 1) / 3);
        const h = (19 * a + b - d - g + 15) % 30;
        const i = Math.floor(c / 4);
        const k = c % 4;
        const l = (32 + 2 * e + 2 * i - h - k) % 7;
        const m = Math.floor((a + 11 * h + 22 * l) / 451);
        const month = Math.floor((h + l - 7 * m + 114) / 31) - 1; // 0-based
        const day   = ((h + l - 7 * m + 114) % 31) + 1;
        return new Date(year, month, day);
    }

    function getSAHolidaysForYear(year) {
        const fixed = [
            [1,  0],  // New Year's Day
            [21, 2],  // Human Rights Day
            [27, 3],  // Freedom Day
            [1,  4],  // Workers' Day
            [16, 5],  // Youth Day
            [9,  7],  // National Women's Day
            [24, 8],  // Heritage Day
            [16, 11], // Day of Reconciliation
            [25, 11], // Christmas Day
            [26, 11], // Day of Goodwill
        ];

        const holidays = new Set();

        fixed.forEach(([day, month]) => {
            const date = new Date(year, month, day);
            const iso  = formatDateLocal(date);
            holidays.add(iso);
            // If the holiday falls on Sunday, observe the Monday
            if (date.getDay() === 0) {
                const monday = new Date(year, month, day + 1);
                holidays.add(formatDateLocal(monday));
            }
        });

        // Good Friday (2 days before Easter)
        const easter = getEasterSunday(year);
        const goodFriday = new Date(easter);
        goodFriday.setDate(easter.getDate() - 2);
        holidays.add(formatDateLocal(goodFriday));

        // Family Day (day after Easter Monday = Easter + 1)
        const familyDay = new Date(easter);
        familyDay.setDate(easter.getDate() + 1);
        holidays.add(formatDateLocal(familyDay));

        return holidays;
    }

    // Cache per year
    const holidayCache = {};
    function updateSelectionSummary() {
        selectedLocationDisplay.textContent = selectedLocationLabel || 'Not selected';
        selectedStudioDisplay.textContent = selectedStudioName || 'Not selected';
    }

    function updateCustomerNameSummary() {
        selectedCustomerNameDisplay.textContent = customerNameInput.value.trim() || 'Not provided';
    }

    if (customerNameInput) {
        customerNameInput.addEventListener('input', updateCustomerNameSummary);
        customerNameInput.addEventListener('change', updateCustomerNameSummary);
    }

    function isPretoriaStudioBSelected() {
        return String(selectedStudioName || '').trim().toLowerCase() === PRETORIA_STUDIO_B_NAME;
    }

    function isBlockedDate(date) {
        const dow = date.getDay();
        if (dow === 0 || dow === 1) return true; // Sunday or Monday
        if (dow === 6 && isPretoriaStudioBSelected()) return true; // Pretoria Studio B closed on Saturdays

        const year = date.getFullYear();
        if (!holidayCache[year]) {
            holidayCache[year] = getSAHolidaysForYear(year);
        }
        return holidayCache[year].has(formatDateLocal(date));
    }
    // ---- End SA public holidays ----

    function formatDateLocal(date) {
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    }

    function formatDateDisplay(date) {
        return date.toLocaleDateString('en-ZA', {
            weekday: 'long',
            day: 'numeric',
            month: 'long',
            year: 'numeric'
        });
    }

    function renderCalendar() {
        const year = currentMonth.getFullYear();
        const month = currentMonth.getMonth();

        calendarMonthLabel.textContent = currentMonth.toLocaleDateString('en-ZA', {
            month: 'long',
            year: 'numeric'
        });

        calendarDays.innerHTML = '';

        const firstDayIndex = new Date(year, month, 1).getDay();
        const daysInMonth = new Date(year, month + 1, 0).getDate();

        for (let i = 0; i < firstDayIndex; i++) {
            const spacer = document.createElement('button');
            spacer.type = 'button';
            spacer.className = 'calendar-day is-empty';
            spacer.disabled = true;
            calendarDays.appendChild(spacer);
        }

        for (let day = 1; day <= daysInMonth; day++) {
            const dayDate = new Date(year, month, day);
            dayDate.setHours(0, 0, 0, 0);

            const dayButton = document.createElement('button');
            dayButton.type = 'button';
            dayButton.className = 'calendar-day';
            dayButton.textContent = day;

            const isoDate = formatDateLocal(dayDate);
            dayButton.dataset.date = isoDate;

            if (dayDate < minBookingDate || isBlockedDate(dayDate)) {
                dayButton.classList.add('is-disabled');
                dayButton.disabled = true;
                if (isBlockedDate(dayDate)) {
                    dayButton.title = dayDate.getDay() === 0 ? 'Closed on Sundays'
                                    : dayDate.getDay() === 1 ? 'Closed on Mondays'
                                    : dayDate.getDay() === 6 && isPretoriaStudioBSelected() ? 'Pretoria Studio B is closed on Saturdays'
                                    : 'Public holiday – closed';
                }
            } else {
                dayButton.addEventListener('click', function() {
                    dateInput.value = isoDate;
                    selectedDateText.textContent = 'Selected: ' + formatDateDisplay(dayDate);

                    document.querySelectorAll('.calendar-day.is-selected').forEach(btn => {
                        btn.classList.remove('is-selected');
                    });
                    dayButton.classList.add('is-selected');

                    loadAvailableTimes();
                });
            }

            if (dateInput.value && dateInput.value === isoDate) {
                dayButton.classList.add('is-selected');
                selectedDateText.textContent = 'Selected: ' + formatDateDisplay(dayDate);
            }

            calendarDays.appendChild(dayButton);
        }

        const firstAllowedMonth = new Date(minBookingDate.getFullYear(), minBookingDate.getMonth(), 1);
        calendarPrev.disabled = currentMonth <= firstAllowedMonth;
    }

    calendarPrev.addEventListener('click', function() {
        const prevMonth = new Date(currentMonth.getFullYear(), currentMonth.getMonth() - 1, 1);
        const firstAllowedMonth = new Date(minBookingDate.getFullYear(), minBookingDate.getMonth(), 1);
        if (prevMonth >= firstAllowedMonth) {
            currentMonth = prevMonth;
            renderCalendar();
        }
    });

    calendarNext.addEventListener('click', function() {
        currentMonth = new Date(currentMonth.getFullYear(), currentMonth.getMonth() + 1, 1);
        renderCalendar();
    });

    renderCalendar();

    // Handle location card clicks
    locationCards.forEach(card => {
        card.addEventListener('click', function() {
            // Remove selected class from all cards
            locationCards.forEach(c => c.classList.remove('selected'));
            // Add selected class to clicked card
            this.classList.add('selected');
            
            // Update hidden input
            const locationId = this.dataset.locationId;
            locationInput.value = locationId;
            selectedLocationLabel = [this.dataset.locationCity, this.dataset.locationName].filter(Boolean).join(' - ');
            updateSelectionSummary();
            
            // Load studios for this location
            loadStudios(locationId);
            checkSubmitReady();
        });
    });

    // Load studios for selected location
    function loadStudios(locationId) {
        studioCardsContainer.innerHTML = '<p class="time-slots-message">Loading studios...</p>';
        studioSelection.style.display = 'none';
        studioInput.value = '';
        selectedStudioName = '';
        updateSelectionSummary();
        document.getElementById('booking_time').value = '';

        if (dateInput.value) {
            loadAvailableTimes();
        }

        if (!locationId) {
            return;
        }

        fetch(`<?php echo SITE_URL; ?>/api/get-studios.php?location_id=${locationId}`)
            .then(response => response.json())
            .then(studios => {
                if (studios.length === 0) {
                    studioCardsContainer.innerHTML = '<p class="time-slots-message">No studios available</p>';
                    studioSelection.style.display = 'block';
                    return;
                }

                studioCardsContainer.innerHTML = '';

                studios.forEach((studio, index) => {
                    const studioCard = document.createElement('button');
                    studioCard.type = 'button';
                    studioCard.className = 'studio-card';
                    studioCard.dataset.studioId = studio.id;
                    studioCard.innerHTML = `
                        <span class="studio-card-label">Studio ${index + 1}</span>
                        <strong>${studio.name}</strong>
                    `;

                    studioCard.addEventListener('click', function() {
                        studioCardsContainer.querySelectorAll('.studio-card').forEach(card => {
                            card.classList.remove('selected');
                        });

                        studioCard.classList.add('selected');
                        studioInput.value = studio.id;
                        selectedStudioName = studio.name || '';
                        updateSelectionSummary();
                        document.getElementById('booking_time').value = '';

                        if (dateInput.value) {
                            const selectedDate = new Date(dateInput.value + 'T00:00:00');
                            if (isPretoriaStudioBSelected() && selectedDate.getDay() === 6) {
                                dateInput.value = '';
                                selectedDateText.textContent = 'Pretoria Studio B is unavailable on Saturdays. Please select another date.';
                                document.querySelectorAll('.calendar-day.is-selected').forEach(btn => {
                                    btn.classList.remove('is-selected');
                                });
                            }
                        }

                        renderCalendar();
                        loadAvailableTimes();
                        checkSubmitReady();
                    });

                    studioCardsContainer.appendChild(studioCard);
                });

                studioSelection.style.display = 'block';

                if (studios.length === 1) {
                    const onlyCard = studioCardsContainer.querySelector('.studio-card');
                    if (onlyCard) {
                        onlyCard.click();
                    }
                }
            })
            .catch(error => {
                console.error('Error loading studios:', error);
                studioCardsContainer.innerHTML = '<p class="time-slots-error">Error loading studios</p>';
                studioSelection.style.display = 'block';
            });
    }

                updateSelectionSummary();
                updateCustomerNameSummary();

    // Load available times when studio and date are selected
    function loadAvailableTimes() {
        const studioId = studioInput.value;
        const date = dateInput.value;
        const container = document.getElementById('timeSlotsContainer');
        const hiddenTimeInput = document.getElementById('booking_time');

        if (!studioId || !date) {
            container.innerHTML = '<p class="time-slots-message">Please select a studio and date to view available time slots</p>';
            hiddenTimeInput.value = '';
            return;
        }

        const selectedDate = new Date(date + 'T00:00:00');
        if (isPretoriaStudioBSelected() && selectedDate.getDay() === 6) {
            container.innerHTML = '<p class="time-slots-message">Pretoria Studio B is unavailable on Saturdays. Please select another date.</p>';
            hiddenTimeInput.value = '';
            checkSubmitReady();
            return;
        }

        container.innerHTML = '<p class="time-slots-message">Loading available times...</p>';

        // Fetch all time slots with availability
        fetch(`<?php echo SITE_URL; ?>/api/get-all-time-slots.php?studio_id=${studioId}&date=${date}`)
            .then(response => response.json())
            .then(data => {
                if (data.error) {
                    container.innerHTML = `<p class="time-slots-error">${data.error}</p>`;
                    return;
                }

                // Create time slots table
                let html = '<div class="time-slots-legend">';
                html += '<span class="legend-item"><span class="legend-dot available"></span> Available</span>';
                html += '<span class="legend-item"><span class="legend-dot taken"></span> Booked</span>';
                html += '<span class="legend-item"><span class="legend-dot selected"></span> Selected</span>';
                html += '</div>';
                
                html += '<div class="time-slots-grid">';
                
                data.slots.forEach(slot => {
                    const statusClass = slot.available ? 'available' : 'taken';
                    const disabled = slot.available ? '' : 'disabled';
                    
                    html += `
                        <div class="time-slot ${statusClass}" 
                             data-time="${slot.time}" 
                             ${disabled}>
                            <div class="time-slot-time">${slot.display}</div>
                            <div class="time-slot-status">${slot.available ? 'Available' : 'Booked'}</div>
                        </div>
                    `;
                });
                
                html += '</div>';
                container.innerHTML = html;

                // Add click handlers to available slots
                const timeSlots = container.querySelectorAll('.time-slot.available');
                timeSlots.forEach(slot => {
                    slot.addEventListener('click', function() {
                        // Remove selected class from all slots
                        timeSlots.forEach(s => s.classList.remove('selected'));
                        // Add selected class to clicked slot
                        this.classList.add('selected');
                        // Update hidden input
                        hiddenTimeInput.value = this.dataset.time;
                        checkSubmitReady();
                    });
                });
            })
            .catch(error => {
                console.error('Error loading times:', error);
                container.innerHTML = '<p class="time-slots-error">Error loading time slots. Please try again.</p>';
            });
    }

    // Handle form submission
    bookingForm.addEventListener('submit', function(e) {
        e.preventDefault();

        // Validate time slot selection
        const hiddenTimeInput = document.getElementById('booking_time');
        if (!hiddenTimeInput.value) {
            alert('Please select a time slot from the available times.');
            return;
        }

        const formData = new FormData(this);
        
        // Explicitly ensure booking_time is in FormData
        formData.set('booking_time', hiddenTimeInput.value);
        
        // Debug: log what we're sending
        console.log('Booking time value:', hiddenTimeInput.value);
        console.log('FormData booking_time:', formData.get('booking_time'));
        
        const submitButton = this.querySelector('button[type="submit"]');
        submitButton.disabled = true;
        submitButton.textContent = 'Processing...';

        fetch('<?php echo SITE_URL; ?>/api/process-booking.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            console.log('Booking response:', data); // Debug log
            
            if (data.success) {
                if (data.payment_method === 'payfast' && data.payment_url) {
                    // Redirect to PayFast
                    console.log('Redirecting to PayFast');
                    window.location.href = data.payment_url;
                } else if (data.payment_method === 'paypal') {
                    // Handle PayPal payment - redirect to PayPal payment page
                    console.log('Redirecting to PayPal payment page');
                    window.location.href = '<?php echo SITE_URL; ?>/pages/paypal-payment.php?booking_id=' + data.booking_id;
                } else {
                    // Redirect to confirmation
                    console.log('Redirecting to confirmation');
                    window.location.href = '<?php echo SITE_URL; ?>/pages/booking-confirmation.php?id=' + data.booking_id;
                }
            } else {
                alert('Error: ' + (data.message || 'An error occurred. Please try again.'));
                submitButton.disabled = false;
                submitButton.textContent = 'Complete Booking';
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred. Please try again.');
            submitButton.disabled = false;
            submitButton.textContent = 'Complete Booking';
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
