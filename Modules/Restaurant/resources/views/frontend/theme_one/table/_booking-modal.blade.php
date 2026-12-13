{{--
    "Reserve a Table" popup, shared by the Book a Table, room and table pages.
    Open it with openBookingModal(tableId, tableName, roomName, seats). If the server refuses the booking,
    the popup opens again with what the guest typed and the reason.
--}}
<div class="modal fade" id="bookingModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0" style="border-radius:22px;overflow:hidden;">
            <div class="booking-modal-header">
                <h5 class="text-white fw-bold mb-0"><i class="bi bi-calendar-check me-2"></i>Reserve a Table</h5>
                <p class="text-white mb-0 opacity-75 small mt-1" id="bookingSubtitle"></p>
            </div>
            <button type="button" class="btn-close position-absolute top-0 end-0 m-3"
                    data-bs-dismiss="modal" style="filter:invert(1);z-index:10;"></button>
            <form action="{{ route('frontend.table.book') }}" method="POST">
                @csrf
                <input type="hidden" name="table_id" id="bookingTableId" value="{{ old('table_id') }}">
                <input type="hidden" name="table_label" id="bookingTableLabel" value="{{ old('table_label') }}">
                <input type="hidden" name="table_seats" id="bookingTableSeats" value="{{ old('table_seats') }}">
                <div class="modal-body p-4">
                    @if ($errors->any())
                    <div class="alert alert-danger py-2" id="bookingError">{{ $errors->first() }}</div>
                    @endif
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-semibold">Your Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control rounded-3" required
                                   placeholder="Full name" value="{{ old('name') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Phone Number</label>
                            <input type="tel" name="phone" class="form-control rounded-3"
                                   placeholder="+977-98XXXXXXXX" value="{{ old('phone') }}">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">Date <span class="text-danger">*</span></label>
                            <input type="date" name="booking_date" class="form-control rounded-3" required
                                   min="{{ \Modules\Restaurant\Support\LocalTime::today() }}" value="{{ old('booking_date') }}">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold">Time <span class="text-danger">*</span></label>
                            <input type="time" name="booking_time" class="form-control rounded-3" required
                                   value="{{ old('booking_time') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Party Size <span class="text-danger">*</span></label>
                            <input type="number" name="party_size" id="bookingParty" class="form-control rounded-3"
                                   required min="1" max="50" value="{{ old('party_size', 2) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Special Requests</label>
                            <textarea name="notes" class="form-control rounded-3" rows="2"
                                      placeholder="Dietary needs, celebrations, seating preferences…">{{ old('notes') }}</textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 px-4 pb-4">
                    <button type="button" class="btn btn-outline-secondary rounded-3 flex-fill"
                            data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-sb-primary rounded-3 flex-fill">
                        <i class="bi bi-check-lg me-1"></i>Confirm Booking
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
(function () {
    const modal = new bootstrap.Modal(document.getElementById('bookingModal'));
    const el = id => document.getElementById(id);

    function show() {
        el('bookingSubtitle').textContent = el('bookingTableLabel').value;
        el('bookingParty').max = Number(el('bookingTableSeats').value) || 50;
        modal.show();
    }
    window.openBookingModal = function (tableId, tableName, roomName, seats) {
        el('bookingTableId').value    = tableId;
        el('bookingTableLabel').value = tableName + ' · ' + roomName + ' · ' + seats + ' seat(s)';
        el('bookingTableSeats').value = seats;
        el('bookingError')?.remove();
        show();
    };
    @if ($errors->any() && old('table_id'))
    show();
    @endif
})();
</script>
@endpush
