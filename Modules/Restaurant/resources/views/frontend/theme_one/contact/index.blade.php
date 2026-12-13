@extends('restaurant::frontend.theme_one.component.layout')

@section('content')
    @include('restaurant::frontend.theme_one.component.page-banner', ['title' => 'Contact & Reservation', 'subtitle' => 'Get in touch with us or send a booking request.'])

    <section class="section-space">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-5">
                    @php
                        $address = trim($settings['contact_address'] ?? '');
                        $phone   = trim($settings['contact_phone'] ?? '');
                        $email   = trim($settings['contact_email'] ?? '');
                        $hours   = trim($settings['opening_hours'] ?? '');
                        $socials = $socialLinks;
                        $hasAny  = $address || $phone || $email || $hours || $socials->isNotEmpty();
                    @endphp
                    <div class="contact-card h-100">
                        <h3 class="fw-bold mb-4"><i class="bi bi-telephone-outbound me-2"></i>Contact Details</h3>

                        @if ($address)
                        <div class="contact-info-item ci-row">
                            <span class="ci-icon"><i class="bi bi-geo-alt"></i></span>
                            <div>
                                <div class="small text-muted">Address</div>
                                <div class="fw-semibold" style="white-space:pre-line;">{{ $address }}</div>
                                <a class="ci-link" href="https://www.google.com/maps/search/?api=1&query={{ urlencode($address) }}" target="_blank" rel="noopener"><i class="bi bi-map me-1"></i>View on map</a>
                            </div>
                        </div>
                        @endif

                        @if ($phone)
                        <div class="contact-info-item ci-row">
                            <span class="ci-icon"><i class="bi bi-telephone"></i></span>
                            <div>
                                <div class="small text-muted">Phone</div>
                                <a class="fw-semibold ci-value" href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}">{{ $phone }}</a>
                            </div>
                        </div>
                        @endif

                        @if ($email)
                        <div class="contact-info-item ci-row">
                            <span class="ci-icon"><i class="bi bi-envelope"></i></span>
                            <div>
                                <div class="small text-muted">Email</div>
                                <a class="fw-semibold ci-value" href="mailto:{{ $email }}">{{ $email }}</a>
                            </div>
                        </div>
                        @endif

                        @if ($hours)
                        <div class="contact-info-item ci-row">
                            <span class="ci-icon"><i class="bi bi-clock"></i></span>
                            <div>
                                <div class="small text-muted">Opening Hours</div>
                                <div class="fw-semibold" style="white-space:pre-line;">{{ $hours }}</div>
                            </div>
                        </div>
                        @endif

                        @if ($socials->isNotEmpty())
                        <div class="contact-info-item ci-row">
                            <span class="ci-icon"><i class="bi bi-share"></i></span>
                            <div>
                                <div class="small text-muted mb-1">Follow Us</div>
                                <div class="ci-social">
                                    @foreach ($socials as $link)
                                        <a href="{{ $link['url'] }}" target="_blank" rel="noopener" aria-label="{{ $link['label'] }}" title="{{ $link['label'] }}"><i class="bi {{ $link['icon'] }}"></i></a>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        @endif

                        @unless ($hasAny)
                        <p class="section-subtitle mb-0">Contact details will appear here soon. Meanwhile, send us a message or a booking request.</p>
                        @endunless
                    </div>
                </div>
                <div class="col-lg-7" id="booking">
                    <div class="contact-card">
                        <h3 class="fw-bold mb-4"><i class="bi bi-calendar-check me-2"></i>Book a Table</h3>
                        @php $bk = $errors->booking; $bkOld = fn ($f, $d = '') => $bk->any() ? old($f, $d) : $d; @endphp
                        @if (session('booking_sent'))
                            <div class="alert alert-success py-2"><i class="bi bi-check-circle me-1"></i>{{ session('booking_sent') }}</div>
                        @elseif ($bk->any())
                            <div class="alert alert-danger py-2">{{ $bk->first() }}</div>
                        @endif
                        <form method="POST" action="{{ route('frontend.contact.book') }}" class="booking-form">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-6"><label class="form-label" for="bkName">Your Name <span class="text-danger">*</span></label>
                                    <input type="text" id="bkName" name="name" class="form-control" maxlength="100" value="{{ $bkOld('name') }}" required></div>
                                <div class="col-md-6"><label class="form-label" for="bkPhone">Phone Number <span class="text-danger">*</span></label>
                                    <input type="tel" id="bkPhone" name="phone" class="form-control" maxlength="20" value="{{ $bkOld('phone') }}" required></div>
                                <div class="col-md-6"><label class="form-label" for="bkDate">Date <span class="text-danger">*</span></label>
                                    <input type="date" id="bkDate" name="booking_date" class="form-control" min="{{ \Modules\Restaurant\Support\LocalTime::today() }}" value="{{ $bkOld('booking_date') }}" required></div>
                                <div class="col-md-6"><label class="form-label" for="bkTime">Time <span class="text-danger">*</span></label>
                                    <input type="time" id="bkTime" name="booking_time" class="form-control" value="{{ $bkOld('booking_time') }}" required></div>
                                <div class="col-md-6"><label class="form-label" for="bkGuests">Guests <span class="text-danger">*</span></label>
                                    <input type="number" id="bkGuests" name="party_size" class="form-control" min="1" max="50" value="{{ $bkOld('party_size', 2) }}" required></div>
                                <div class="col-md-6"><label class="form-label" for="bkEmail">Email Address</label>
                                    <input type="email" id="bkEmail" name="email" class="form-control" maxlength="100" value="{{ $bkOld('email') }}"></div>
                                <div class="col-12"><label class="form-label" for="bkNotes">Special Request</label>
                                    <textarea id="bkNotes" name="notes" class="form-control" rows="3" maxlength="500">{{ $bkOld('notes') }}</textarea></div>
                                <div class="col-12"><button class="btn btn-sb-primary" type="submit">Send Booking Request</button></div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="row g-4 mt-2">
                <div class="col-lg-12" id="message">
                    <div class="contact-card">
                        <h3 class="fw-bold mb-4"><i class="bi bi-chat-dots me-2"></i>Quick Message</h3>
                        @php $msg = $errors->message; $msgOld = fn ($f) => $msg->any() ? old($f) : ''; @endphp
                        @if (session('message_sent'))
                            <div class="alert alert-success py-2"><i class="bi bi-check-circle me-1"></i>{{ session('message_sent') }}</div>
                        @elseif ($msg->any())
                            <div class="alert alert-danger py-2">{{ $msg->first() }}</div>
                        @endif
                        <form method="POST" action="{{ route('frontend.contact.message') }}" class="contact-form">
                            @csrf
                            <div class="row g-3">
                                <div class="col-md-6"><label class="form-label" for="msgName">Full Name <span class="text-danger">*</span></label>
                                    <input type="text" id="msgName" name="name" class="form-control" maxlength="100" value="{{ $msgOld('name') }}" required></div>
                                <div class="col-md-6"><label class="form-label" for="msgEmail">Email Address <span class="text-danger">*</span></label>
                                    <input type="email" id="msgEmail" name="email" class="form-control" maxlength="100" value="{{ $msgOld('email') }}" required></div>
                                <div class="col-12"><label class="form-label" for="msgSubject">Subject <span class="text-danger">*</span></label>
                                    <input type="text" id="msgSubject" name="subject" class="form-control" maxlength="150" value="{{ $msgOld('subject') }}" required></div>
                                <div class="col-12"><label class="form-label" for="msgBody">Message <span class="text-danger">*</span></label>
                                    <textarea id="msgBody" name="message" class="form-control" rows="5" maxlength="3000" required>{{ $msgOld('message') }}</textarea></div>
                                <div class="col-12"><button class="btn btn-sb-primary" type="submit">Send Message</button></div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
