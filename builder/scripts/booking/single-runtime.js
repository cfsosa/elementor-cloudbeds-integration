import {
	BOOKING_WIDGET_ROLE_MAPS,
	bindSharedBookingFlow,
	buildBookingAvailabilityRequestData,
	buildCanonicalBookingSourceContext,
	buildBookingRoomTemplateRequestData,
	createBookingWidgetRuntimeContext,
	getBookingDateRangeFromValue,
	initializeBookingAutoDateSearch,
	initializeBookingPhoneInput,
	populateBookingCountryOptions,
	refreshBookingTotals,
	renderBookingBillCart,
	requestBookingFees,
	toggleBookingStepButton,
} from './core';
import {
	createSingleStateCard,
	getJQuery,
	getUrlParam,
	request,
} from './shared';

class BookingSingleRuntime {
	constructor(root) {
		const context = createBookingWidgetRuntimeContext(root, {
			roleMap: BOOKING_WIDGET_ROLE_MAPS.single,
		});

		this.$ = context.$;
		this.$root = context.$root;
		this.config = context.config;
		this.state = context.state;
		Object.assign(this, context.elements);
	}

	init() {
		if (!this.$form.length || !this.$daterange.length) {
			return;
		}

		this.populateCountryOptions();
		this.initializePhoneInput();
		this.initializeDatepicker();
		this.bindEvents();
		this.loadFees();
	}

	populateCountryOptions() {
		populateBookingCountryOptions(this.$guestCountry);
	}

	initializePhoneInput() {
		initializeBookingPhoneInput(this.$guestPhone);
	}

	initializeDatepicker() {
		initializeBookingAutoDateSearch(this, {
			revealRoomsMain: true,
			runSearchOnInit: true,
			onDateRangeSelected: () => {
				this.reloadRooms();
			},
		});
	}

	bindEvents() {
		bindSharedBookingFlow(this, {
			buildReviewExtraFields: ({ invoiceData }) => this.buildReviewExtraFields({ invoiceData }),
			buildReservationBookingData: ({ invoiceData }) => this.buildReservationBookingData({ invoiceData }),
			resolveCheckoutPostId: ({ invoiceData }) => this.getPrimaryCheckoutPostId(invoiceData),
		});
	}

	loadFees() {
		requestBookingFees(this.config).then((fees) => {
			this.state.fees = fees;

			if (this.$roomsCart.children().length > 0) {
				refreshBookingTotals(this);
			}
		});
	}

	getSelectedDateRange() {
		return getBookingDateRangeFromValue(this.$daterange.val());
	}

	resetCart() {
		if (this.$roomsCart.children().length > 0) {
			this.$roomsCart.empty();
			toggleBookingStepButton(this.$goStep2, false);
			renderBookingBillCart(this.$billCart, this.$roomsCart, [], 0, 0);
		}
	}

	reloadRooms() {
		const dateRange = this.getSelectedDateRange();

		if (!dateRange || !this.config.key || !this.config.property || !this.config.id) {
			return;
		}

		this.state.requestIndex += 1;
		const requestIndex = this.state.requestIndex;

		this.$roomsAvailable.addClass('is-loading').html(createSingleStateCard('Loading rooms...'));
		this.resetCart();

		request({
			data: buildBookingAvailabilityRequestData(this.config, dateRange),
		})
			.done((response) => {
				if (requestIndex !== this.state.requestIndex) {
					return;
				}

				this.renderAvailableRooms(response);
			})
			.fail(() => {
				if (requestIndex !== this.state.requestIndex) {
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
			const rooms = Array.isArray(property.propertyRooms) ? property.propertyRooms : [];

			rooms.forEach((room) => {
				renderRequests.push(
					request({
						type: 'POST',
						dataType: 'html',
						data: buildBookingRoomTemplateRequestData(propertyId, propertyCurrency, room, {
							source_post_id: this.config.id || this.config.post_id || 0,
						}),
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

	getFeeMap() {
		const sourcePostId = Number(this.config.id || this.config.post_id || 0);

		if (!sourcePostId) {
			return {};
		}

		return {
			[sourcePostId]: Array.isArray(this.state.fees) ? this.state.fees : [],
		};
	}

	buildReviewExtraFields({ invoiceData }) {
		const sourceContext = buildCanonicalBookingSourceContext(invoiceData, {
			propertyId: this.config.property,
			bookingSourcePostId: this.config.id || this.config.post_id || 0,
		});
		const dateRange = this.getSelectedDateRange() || {};

		return {
			startDate: dateRange.checkin || '',
			endDate: dateRange.checkout || '',
			propertyID: sourceContext.propertyId || this.config.property,
			bookingSourcePostId: sourceContext.sourcePostId || this.config.id,
		};
	}

	buildReservationBookingData({ invoiceData }) {
		const sourceContext = buildCanonicalBookingSourceContext(invoiceData, {
			propertyId: this.config.property,
			bookingSourcePostId: this.config.id || this.config.post_id || 0,
		});
		const sourcePostId = Number(sourceContext.sourcePostId || this.config.id || this.config.post_id || 0);

		return {
			propertyId: sourceContext.propertyId || this.config.property,
			bookingSourcePostId: sourcePostId,
			sourceMode: this.config.source_mode || 'single',
			sourceIds: sourceContext.sourcePostIds.length > 0 ? sourceContext.sourcePostIds : (sourcePostId > 0 ? [sourcePostId] : []),
		};
	}

	getPrimaryCheckoutPostId(invoiceData = {}) {
		const sourceContext = buildCanonicalBookingSourceContext(invoiceData, {
			bookingSourcePostId: this.config.id || this.config.post_id || 0,
		});

		return Number(sourceContext.sourcePostId || this.$reservationForm.find('input[name="bookingSourcePostId"]').val() || this.config.id || this.config.post_id || 0);
	}
}

export function initBookingSingleWidgets() {
	const $ = getJQuery();

	$('[data-cbint-booking-single]').each((_, root) => {
		const runtime = new BookingSingleRuntime(root);
		runtime.init();
	});
}
