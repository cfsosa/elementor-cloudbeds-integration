import flatpickr from 'flatpickr';
import countries from 'country-list';
import intlTelInput from 'intl-tel-input';
import {
	collectResponseErrors,
	createSingleStateCard,
	getJQuery,
	getUrlParam,
	normalizeRoomCollection,
	parseRangeValue,
	readElementConfig,
	request,
	updateUrlParams,
} from './shared';

class BookingSingleRuntime {
	constructor(root) {
		this.$ = getJQuery();
		this.$root = this.$(root);
		this.config = readElementConfig(this.$root);
		this.fees = [];
		this.requestIndex = 0;
		this.$daterange = this.$root.find('[data-role="daterange"]').first();
		this.$roomsMain = this.$root.find('[data-role="rooms-main"]').first();
		this.$roomsAvailable = this.$root.find('[data-role="rooms-available"]').first();
		this.$datesCart = this.$root.find('[data-role="dates-cart"]').first();
		this.$roomsCart = this.$root.find('[data-role="rooms-cart"]').first();
		this.$billCart = this.$root.find('[data-role="bill-cart"]').first();
		this.$goStep2 = this.$root.find('[data-role="go-step-2"]').first();
		this.$step1 = this.$root.find('[data-role="step-1"]').first();
		this.$step2 = this.$root.find('[data-role="step-2"]').first();
		this.$roomModal = this.$root.find('[data-role="room-modal"]').first();
		this.$roomModalBody = this.$root.find('[data-role="room-modal-body"]').first();
		this.$reservationForm = this.$root.find('[data-role="reservation-form"]').first();
		this.$formLeft = this.$root.find('[data-role="form-left"]').first();
		this.$formRight = this.$root.find('[data-role="form-right"]').first();
		this.$roomsInvoice = this.$root.find('[data-role="rooms-invoice"]').first();
		this.$guestCountry = this.$root.find('[data-role="guest-country"]').first();
		this.$guestPhone = this.$root.find('[data-role="guest-phone"]').first();
	}

	init() {
		if (!this.$daterange.length) {
			return;
		}

		this.populateCountryOptions();
		this.initializePhoneInput();
		this.initializeDatepicker();
		this.bindEvents();
		this.loadFees();
	}

	populateCountryOptions() {
		if (!this.$guestCountry.length || this.$guestCountry.children().length > 0) {
			return;
		}

		countries.getData().forEach((country) => {
			this.$guestCountry.append(`<option value="${country.code}">${country.name} (${country.code})</option>`);
		});
	}

	initializePhoneInput() {
		if (!this.$guestPhone.length) {
			return;
		}

		intlTelInput(this.$guestPhone[0], {
			initialCountry: 'co',
			preferredCountries: ['co', 'us', 'mx'],
			separateDialCode: true,
		});
	}

	initializeDatepicker() {
		const checkin = getUrlParam('checkin');
		const checkout = getUrlParam('checkout');
		const hasDates = checkin && checkout;

		flatpickr(this.$daterange[0], {
			mode: 'range',
			dateFormat: 'Y-m-d',
			minDate: 'today',
			defaultDate: hasDates ? [checkin, checkout] : null,
			onClose: () => {
				this.reloadRooms();
				this.updateBookingDates();
				this.updateBookingUrl();

				if (this.$roomsMain.hasClass('visually-hidden')) {
					this.$roomsMain.removeClass('visually-hidden');
				}
			},
		});

		if (hasDates) {
			this.reloadRooms();
			this.updateBookingDates();
			this.$roomsMain.removeClass('visually-hidden');
		}
	}

	bindEvents() {
		this.$root.on('click', '.room-description-btn', (event) => {
			const $button = this.$(event.currentTarget);
			const $card = $button.closest('.room-card');
			const $description = $card.find('div.room-description').first();
			const content = $description.html();

			$description.html('').addClass('current-modal');
			this.$roomModalBody.html(content);
			this.$roomModal.fadeIn(500);
		});

		this.$root.on('click', '.room-modal-close', () => {
			this.closeModal();
		});

		this.$roomModal.on('click', (event) => {
			if (event.target === this.$roomModal[0]) {
				this.closeModal();
			}
		});

		this.$root.on('click', '.select-rate', (event) => {
			this.handleSelectRate(event);
		});

		this.$root.on('click', '.remove-room-type', (event) => {
			this.handleRemoveRoomType(event);
		});

		this.$root.on('change', '.checkout-room select.adults, .checkout-room select.children', (event) => {
			this.handleGuestSelectionChange(event);
		});

		this.$goStep2.on('click', (event) => {
			this.handleStep2Open(event);
		});

		this.$root.find('[data-role="back-step-1"]').first().on('click', (event) => {
			event.preventDefault();
			this.$step2.hide();
			this.$step1.fadeIn(500);
		});

		this.$reservationForm.on('submit', (event) => {
			this.handleReservationSubmit(event);
		});
	}

	closeModal() {
		this.$roomModal.fadeOut(500);
		const description = this.$roomModalBody.html();
		this.$root.find('.current-modal').html(description).removeClass('current-modal');
	}

	getBookingRequestId() {
		return this.config.id || this.config.active_source_id || this.config.post_id || 0;
	}

	loadFees() {
		const bookingRequestId = this.getBookingRequestId();

		if (!bookingRequestId) {
			return;
		}

		request({
			data: {
				action: 'tax_and_fee',
				postid: bookingRequestId,
			},
		}).then((fees) => {
			this.fees = Array.isArray(fees) ? fees : [];
		});
	}

	getSelectedDateRange() {
		const [checkin, checkout] = parseRangeValue(this.$daterange.val());

		if (!checkin || !checkout) {
			return null;
		}

		return { checkin, checkout };
	}

	updateBookingUrl() {
		const dateRange = this.getSelectedDateRange();

		if (!dateRange) {
			return;
		}

		updateUrlParams({
			checkin: dateRange.checkin,
			checkout: dateRange.checkout,
		});
	}

	updateBookingDates() {
		const dateRange = this.getSelectedDateRange();

		if (!dateRange) {
			return;
		}

		this.$root.find('input[name="startDate"]').val(dateRange.checkin);
		this.$root.find('input[name="endDate"]').val(dateRange.checkout);

		const nights = (new Date(dateRange.checkout) - new Date(dateRange.checkin)) / 86400000;
		this.$datesCart.html(`<p>${nights} Nights</p><h4>${this.$daterange.val()}</h4>`);
	}

	resetCart() {
		if (this.$roomsCart.children().length > 0) {
			this.$roomsCart.empty();
			this.toggleStep2Button();
			this.renderBillCart([], 0, 0);
		}
	}

	reloadRooms() {
		const dateRange = this.getSelectedDateRange();
		const bookingRequestId = this.getBookingRequestId();

		if (!dateRange || !bookingRequestId) {
			return;
		}

		this.requestIndex += 1;
		const requestIndex = this.requestIndex;

		this.$roomsAvailable.addClass('is-loading').html(createSingleStateCard('Loading rooms...'));
		this.resetCart();

		request({
			data: {
				action: 'get_available_room_types',
				current_url: window.location.href,
				checkin: dateRange.checkin,
				checkout: dateRange.checkout,
				postid: bookingRequestId,
			},
		})
			.done((response) => {
				if (requestIndex !== this.requestIndex) {
					return;
				}

				this.renderAvailableRooms(response);
			})
			.fail(() => {
				if (requestIndex !== this.requestIndex) {
					return;
				}

				this.$roomsAvailable
					.html(createSingleStateCard('Try again later.'))
					.removeClass('is-loading');
			});
	}

	renderAvailableRooms(response) {
		if (!response || response.success === false || !Array.isArray(response.data)) {
			this.$roomsAvailable
				.html(createSingleStateCard('Try again later.'))
				.removeClass('is-loading');
			return;
		}

		if (response.data.length === 0) {
			this.$roomsAvailable
				.html(createSingleStateCard('No rooms available for this dates.'))
				.removeClass('is-loading');
			return;
		}

		const renderRequests = [];

		response.data.forEach((property) => {
			const propertyId = property.propertyID;
			const propertyCurrency = property.propertyCurrency;

			normalizeRoomCollection(property).forEach((room) => {
				renderRequests.push(
					request({
						type: 'POST',
						dataType: 'html',
						data: {
							action: 'render_room_template',
							id: propertyId,
							currency: propertyCurrency,
							room,
						},
					})
				);
			});
		});

		Promise.all(renderRequests).then((responses) => {
			this.$roomsAvailable.empty().append(responses.join('')).removeClass('is-loading');
			this.highlightRequestedRoomType();
		});
	}

	highlightRequestedRoomType() {
		const roomTypeId = getUrlParam('cbint_room_type');

		if (!roomTypeId) {
			return;
		}

		this.$roomsAvailable.find('.room-card').removeClass('is-selected-from-directory');
		const $selectedRoom = this.$roomsAvailable.find(`.room-card[data-room="${roomTypeId}"]`).first();

		if ($selectedRoom.length) {
			$selectedRoom.addClass('is-selected-from-directory');
		}
	}

	toggleStep2Button() {
		if (this.$roomsCart.children().length > 0) {
			this.$goStep2.prop('disabled', false).removeClass('disabled');
			return;
		}

		this.$goStep2.prop('disabled', true).addClass('disabled');
	}

	updateGuestSelectors($form) {
		const maxGuests = parseInt($form.find('input[name="maxGuests"]').val(), 10) || 0;
		const $adults = $form.find('select.adults');
		const $children = $form.find('select.children');
		let adults = parseInt($adults.val(), 10) || 0;
		let children = parseInt($children.val(), 10) || 0;

		if (adults < 1) {
			adults = 1;
			$adults.val(adults);
		}

		if (children >= maxGuests) {
			children = Math.max(maxGuests - 1, 0);
			$children.val(children);
		}

		$adults.find('option').each((_, option) => {
			const value = parseInt(this.$(option).val(), 10);
			this.$(option).toggle(value + children <= maxGuests);
		});

		$children.find('option').each((_, option) => {
			const value = parseInt(this.$(option).val(), 10);
			this.$(option).toggle(value + adults <= maxGuests);
		});
	}

	handleSelectRate(event) {
		event.preventDefault();

		if (this.$roomsMain.length) {
			this.$('html, body').animate({ scrollTop: this.$roomsMain.offset().top - 124 }, 500);
		}

		const $button = this.$(event.currentTarget);
		const $card = $button.closest('.room-card');
		const $form = $card.find('form.checkout-room').first();
		const $quantity = $card.find('.room-quantity-select').first();
		const roomType = $card.data('room');
		const roomName = $card.find('.room-info h3').text();
		const quantity = parseInt($quantity.val(), 10) || 1;
		let $container = this.$roomsCart.find(`.cart-room[data-roomtype="${roomType}"]`);

		$form.find('[name="roomRateID"]').val($button.data('rateid'));
		$form.find('[name="totalPrice"]').val($button.data('rate').toLocaleString()).data('rate', $button.data('rate'));

		if ($container.length) {
			$container.empty();
		} else {
			$container = this.$(
				`<div class="cart-room" data-roomtype="${roomType}"><span><h4>${roomName}</h4><button type="button" class="remove-room-type">Remove</button></span></div>`
			);
			this.$roomsCart.append($container);
			$card.find('.select-rate').prop('disabled', true).addClass('disabled');
			$quantity.prop('disabled', true).addClass('disabled');
		}

		for (let index = 0; index < quantity; index += 1) {
			const $clone = $form.clone(true, true);
			$clone.attr('data-copy', index);
			$container.append($clone);
		}

		this.toggleStep2Button();
		this.refreshTotals();
	}

	handleRemoveRoomType(event) {
		const $cartRoom = this.$(event.currentTarget).closest('.cart-room');
		const roomTypeID = $cartRoom.data('roomtype');
		const $item = this.$root.find(`.room-card form [name="roomTypeID"][value="${roomTypeID}"]`);

		$item.closest('.room-card').find('.select-rate').prop('disabled', false).removeClass('disabled');
		$item.closest('.room-card').find('.room-quantity-select').prop('disabled', false).removeClass('disabled');

		$cartRoom.remove();
		this.toggleStep2Button();
		this.refreshTotals();
	}

	handleGuestSelectionChange(event) {
		const $form = this.$(event.currentTarget).closest('.checkout-room');
		const roomType = $form.find('input[name="roomTypeID"]').val();
		const roomRate = $form.find('input[name="roomRateID"]').val();
		const adults = $form.find('.adults').val();
		const children = $form.find('.children').val();
		const dateRange = this.getSelectedDateRange();
		const bookingRequestId = this.getBookingRequestId();

		this.updateGuestSelectors($form);

		if (!dateRange || !bookingRequestId) {
			return;
		}

		request({
			data: {
				action: 'get_room_pricing',
				current_url: window.location.href,
				checkin: dateRange.checkin,
				checkout: dateRange.checkout,
				postid: bookingRequestId,
				room: roomType,
				rate: roomRate,
				adults,
				children,
			},
		}).then((response) => {
			const price = response?.data?.[0]?.totalRate;

			if (price !== undefined) {
				$form.find('.price').val(price);
			}
		});
	}

	buildInvoiceData() {
		let totalAll = 0;
		let currencyAll = '';
		const rooms = [];
		const adults = [];
		const children = [];

		this.$roomsCart.find('.cart-room').each((_, cartRoom) => {
			const $cartRoom = this.$(cartRoom);
			const roomTypeID = $cartRoom.data('roomtype');
			const roomName = $cartRoom.find('h4').text();

			$cartRoom.find('form.checkout-room').each((__, form) => {
				const $form = this.$(form);
				const roomID = `${roomTypeID}-${$form.data('copy')}`;
				const total = Number($form.find('[name="totalPrice"]').data('rate') || 0);
				const rateID = parseInt($form.find('[name="roomRateID"]').val(), 10);
				const currency = $form.find('small').text();
				const adultCount = parseInt($form.find('.adults').val(), 10);
				const childCount = parseInt($form.find('.children').val(), 10);

				totalAll += total;

				if (!currencyAll) {
					currencyAll = currency;
				}

				rooms.push({
					roomTypeID,
					roomName,
					roomID,
					quantity: 1,
					rateID,
				});

				if (adultCount > 0) {
					adults.push({
						roomTypeID,
						roomID,
						quantity: adultCount,
					});
				}

				children.push({
					roomTypeID,
					roomID,
					quantity: childCount,
				});
			});
		});

		return {
			invoiceData: {
				rooms,
				adults,
				children,
			},
			totalAll,
			currencyAll,
		};
	}

	renderBillCart(appliedFees = [], totalFees = 0, totalAll = 0) {
		const currency = this.$roomsCart.find('.cart-room').first().find('small').text();
		const grandTotal = totalAll + totalFees;
		let feesHtml = '';

		if (appliedFees.length > 0) {
			appliedFees.forEach((fee) => {
				feesHtml += `
					<div class="bill-item fee">
						<span><small>(${fee.name})</small></span>
						<small>${currency}</small>
						<span class="amount">${fee.value.toLocaleString()}</span>
					</div>
				`;
			});
		} else {
			feesHtml = `
				<div class="bill-item fee empty">
					<span>No fees applied</span>
					<span class="amount">0</span>
				</div>
			`;
		}

		this.$billCart.empty().append(`
			<div class="bill-item subtotal">
				<span>Subtotal</span><small>${currency}</small>
				<span class="amount" id="bill-subtotal">${totalAll.toLocaleString()}</span>
			</div>
			<div class="bill-fees-list" id="bill-fees">${feesHtml}</div>
			<div class="bill-item total-fees">
				<span>Total Fees</span>
				<small>${currency}</small>
				<span class="amount" id="bill-total-fees">${totalFees.toLocaleString()}</span>
			</div>
			<div class="bill-item grand-total">
				<span>Grand Total</span>
				<small>${currency}</small>
				<span class="amount" id="bill-grand-total">${grandTotal.toLocaleString()}</span>
			</div>
		`);

		this.$billCart.data('totalFees', totalFees);
	}

	calculateFees({ invoiceData, totalAll, checkin, checkout }) {
		const rooms = invoiceData.rooms;
		const adults = invoiceData.adults;
		const children = invoiceData.children;
		const appliedFees = [];
		let totalFees = 0;

		this.fees.forEach((fee) => {
			if (fee.isDeleted) {
				return;
			}

			if (!Array.isArray(fee.roomTypes) || fee.roomTypes.length === 0) {
				return;
			}

			const appliesToRoom = rooms.some((room) =>
				fee.roomTypes.some((roomType) => parseInt(roomType.roomTypeID, 10) === parseInt(room.roomTypeID, 10))
			);

			if (!appliesToRoom) {
				return;
			}

			let feeValue = 0;

			switch (fee.amountType) {
				case 'fixed':
				case 'fixed_per_reservation':
					feeValue = parseFloat(fee.amount);
					break;
				case 'fixed_per_accomodation':
					rooms.forEach((room) => {
						const matchesRoom = fee.roomTypes.some(
							(roomType) => parseInt(roomType.roomTypeID, 10) === parseInt(room.roomTypeID, 10)
						);

						if (matchesRoom) {
							feeValue += parseFloat(fee.amount) * room.quantity;
						}
					});
					break;
				case 'fixed_per_person': {
					const totalAdults = adults.reduce((sum, room) => sum + room.quantity, 0);
					const totalChildren = children.reduce((sum, room) => sum + room.quantity, 0);
					feeValue = (totalAdults + totalChildren) * parseFloat(fee.amount);
					break;
				}
				case 'percentage':
					feeValue = totalAll * (parseFloat(fee.amount) / 100);
					break;
				default:
					feeValue = 0;
			}

			feeValue = parseFloat(feeValue.toFixed(2));

			if (feeValue > 0) {
				appliedFees.push({
					name: fee.name,
					amountType: fee.amountType,
					value: feeValue,
					checkin,
					checkout,
				});
				totalFees += feeValue;
			}
		});

		const formattedTotalFees = parseFloat(totalFees.toFixed(2));
		this.renderBillCart(appliedFees, formattedTotalFees, totalAll);

		return {
			totalFees: formattedTotalFees,
			appliedFees,
		};
	}

	refreshTotals() {
		const { invoiceData, totalAll } = this.buildInvoiceData();
		const dateRange = this.getSelectedDateRange();

		if (!dateRange) {
			return;
		}

		this.calculateFees({
			invoiceData,
			totalAll,
			checkin: dateRange.checkin,
			checkout: dateRange.checkout,
		});
	}

	handleStep2Open(event) {
		event.preventDefault();

		this.$step1.hide();
		this.$step2.fadeIn(500);
		this.$('html, body').animate({ scrollTop: this.$step2.offset().top - 124 }, 500);
		this.$root.find("input[name='propertyID']").val(this.config.property);

		if (this.$roomsCart.children().length === 0) {
			return;
		}

		const { invoiceData, totalAll, currencyAll } = this.buildInvoiceData();
		this.$roomsInvoice.empty();

		invoiceData.rooms.forEach((room) => {
			const adults = invoiceData.adults.find((item) => item.roomID === room.roomID)?.quantity || 0;
			const children = invoiceData.children.find((item) => item.roomID === room.roomID)?.quantity || 0;

			this.$roomsInvoice.append(`
				<div class="invoice-room">
					<h4>Room: ${room.roomName}</h4>
					<div class="invoice-room-item" data-roomid="${room.roomID}">
						<p>Adults: ${adults}, Children: ${children}</p>
					</div>
				</div>
			`);
		});

		const totalFees = Number(this.$billCart.data('totalFees') || 0);
		const grandTotal = totalFees + totalAll;

		this.$roomsInvoice.append(`<h4 id="amount">Subtotal: <small>${currencyAll}</small> ${totalAll.toLocaleString()}</h4>`);
		this.$roomsInvoice.append(`<h4 id="feesamount">Fees: <small>${currencyAll}</small> ${totalFees.toLocaleString()}</h4>`);
		this.$roomsInvoice.append(`<h3 id="finalamount">Total: <small>${currencyAll}</small> ${grandTotal.toLocaleString()}</h3>`);
		this.$roomsInvoice.data('invoice', invoiceData);
		this.$roomsInvoice.data('currency', currencyAll.split(' ')[1]);
		this.$roomsInvoice.data('total', grandTotal);
	}

	handleReservationSubmit(event) {
		event.preventDefault();
		this.$formLeft.addClass('is-loading');
		this.$formRight.addClass('is-loading');

		if (!this.$reservationForm[0].checkValidity()) {
			this.$formLeft.removeClass('is-loading');
			this.$formRight.removeClass('is-loading');
			this.$reservationForm[0].reportValidity();
			return;
		}

		const invoice = this.$roomsInvoice.data('invoice');
		const currency = this.$roomsInvoice.data('currency');
		const total = this.$roomsInvoice.data('total');
		const booking = {};

		this.$reservationForm.serializeArray().forEach((field) => {
			booking[field.name] = field.value;
		});

		Object.assign(booking, invoice);

		request({
			type: 'POST',
			data: {
				action: 'prepare_bold_checkout',
				current_url: window.location.href,
				currency,
				total,
				checkin: booking.startDate,
				checkout: booking.endDate,
				postid: this.config.id,
				booking: JSON.stringify(booking),
			},
		})
			.done((response) => {
				const checkoutData = response?.data?.checkout;

				if (!checkoutData || typeof window.BoldCheckout !== 'function') {
					this.$formLeft.removeClass('is-loading');
					this.$formRight.removeClass('is-loading');
					this.$formRight.html('<h2>Payment unavailable</h2><h3>We could not initialize Bold checkout. Please try again in a moment.</h3>');
					return;
				}

				this.$roomsInvoice.data('paymentReference', response.data.reference_id);
				this.$roomsInvoice.data('paymentMerchantReference', response.data.merchant_reference || response.data.reference_id);
				this.$roomsInvoice.data('paymentOrderId', response.data.order_id || response.data.reference_id);
				this.$roomsInvoice.data('paymentTransaction', response.data.transaction_id);

				const checkout = new window.BoldCheckout({
					currency: checkoutData.currency,
					apiKey: checkoutData.apiKey,
					amount: checkoutData.amount,
					orderId: checkoutData.orderId,
					redirectionUrl: checkoutData.redirectionUrl,
					integritySignature: checkoutData.integritySignature,
				});

				this.$formLeft.removeClass('is-loading');
				this.$formRight.removeClass('is-loading');
				this.$formRight.append('<p class="payment-pending-note">You will be redirected to Bold to complete your payment.</p>');
				checkout.open();
			})
			.fail(() => {
				this.$formLeft.removeClass('is-loading');
				this.$formRight.removeClass('is-loading');
			});
	}
}

export function initBookingSingleWidgets() {
	const $ = getJQuery();

	$('[data-cbint-booking-single]').each((_, root) => {
		const runtime = new BookingSingleRuntime(root);
		runtime.init();
	});
}
