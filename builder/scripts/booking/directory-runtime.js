import {
	BOOKING_DATE_QUERY_PARAM_KEYS,
	BOOKING_REVIEW_PLACEHOLDER_TEXT,
	BOOKING_WIDGET_ROLE_MAPS,
	bindSharedBookingFlow,
	buildCanonicalBookingSourceContext,
	buildBookingDirectoryRoomCardRequestData,
	buildBookingStaySummary,
	buildDirectoryAvailabilityRequestData,
	createBookingWidgetRuntimeContext,
	getBookingDateRangeFromValue,
	initializeBookingAutoDateSearch,
	initializeBookingPhoneInput,
	populateBookingCountryOptions,
	refreshBookingTotals,
	requestBookingFees,
	resetBookingReservationState,
	syncBookingDateSelection,
} from './core';
import {
	collectResponseErrors,
	escapeHtml,
	getJQuery,
	request,
} from './shared';

class BookingDirectoryRuntime {
	constructor(root) {
		const context = createBookingWidgetRuntimeContext(root, {
			configDefaults: {
				source_mode: 'all',
				result_mode: 'grouped',
			},
			roleMap: BOOKING_WIDGET_ROLE_MAPS.directory,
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

	bindEvents() {
		bindSharedBookingFlow(this, {
			buildReviewExtraFields: ({ invoiceData }) => this.buildReviewExtraFields({ invoiceData }),
			buildReservationBookingData: ({ invoiceData }) => this.buildReservationBookingData({ invoiceData }),
			resolveCheckoutPostId: ({ invoiceData }) => this.getPrimaryCheckoutPostId(invoiceData),
			validateReservationBooking: ({ invoiceData, bookingData, booking }) => this.validateReservationBooking({ invoiceData, bookingData, booking }),
		});
	}

	populateCountryOptions() {
		populateBookingCountryOptions(this.$guestCountry);
	}

	initializePhoneInput() {
		initializeBookingPhoneInput(this.$guestPhone);
	}

	loadFees() {
		const sourceIds = Array.isArray(this.config.source_ids) ? this.config.source_ids : [];

		if (!sourceIds.length) {
			return;
		}

		Promise.all(
			sourceIds.map((sourceId) =>
				requestBookingFees({
					id: sourceId,
					post_id: sourceId,
					source_ids: [sourceId],
				}).then((fees) => [sourceId, fees])
			)
		).then((results) => {
			const feeMap = {};

			results.forEach(([sourceId, fees]) => {
				feeMap[sourceId] = Array.isArray(fees) ? fees : [];
			});

			this.state.feeMap = feeMap;

			if (this.$roomsCart.children().length > 0) {
				refreshBookingTotals(this);
			}
		});
	}

	initializeDatepicker() {
		initializeBookingAutoDateSearch(this, {
			queryParamKeys: BOOKING_DATE_QUERY_PARAM_KEYS.directory,
			fallbackQueryParamKeys: [BOOKING_DATE_QUERY_PARAM_KEYS.directoryLegacy],
			additionalUrlParams: {
				cbint_directory_widget: this.config.widget_id || '',
				cbint_directory_checkin: '',
				cbint_directory_checkout: '',
			},
			runSearchOnInit: this.$resultsShell.find('.room-card').length === 0,
			onDateRangeSelected: () => {
				this.runSearch({ syncSelection: false });
			},
		});
	}

	getSelectedDateRange() {
		return getBookingDateRangeFromValue(this.$daterange.val());
	}

	runSearch({ syncSelection = true } = {}) {
		const sourceIds = Array.isArray(this.config.source_ids) ? this.config.source_ids : [];
		const dateRange = syncSelection
			? syncBookingDateSelection(this)
			: (this.state.dateRange || this.getSelectedDateRange());

		if (!sourceIds.length) {
			this.renderEmptyState();
			return;
		}

		if (!dateRange) {
			this.renderNotice(['Please select both check-in and check-out dates.']);
			return;
		}

		this.setLoadingState();
		this.$root.addClass('is-loading');
		this.resetCart();
		this.$step2.hide();
		this.$step1.show();
		this.state.requestIndex += 1;
		const requestIndex = this.state.requestIndex;

		request({
			data: buildDirectoryAvailabilityRequestData(this.config, dateRange, {
				source_ids: sourceIds,
			}),
		})
			.done((response) => {
				if (requestIndex !== this.state.requestIndex) {
					return;
				}

				if (response?.success === false) {
					const errorMessage = response?.data?.error || 'Unable to load availability right now.';
					this.renderNotice([errorMessage]);
					return;
				}

				this.renderResults(response || {}, requestIndex);
			})
			.fail(() => {
				if (requestIndex !== this.state.requestIndex) {
					return;
				}

				this.renderNotice(['Unable to load availability right now.']);
			})
			.always(() => {
				if (requestIndex !== this.state.requestIndex) {
					return;
				}

				this.$root.removeClass('is-loading');
			});
	}

	setLoadingState() {
		this.$resultsShell.html('<p class="cbint-booking-directory__loading">Loading availability...</p>');
	}

	renderEmptyState() {
		this.$resultsShell.html(`<p class="cbint-booking-directory__empty">${escapeHtml(this.config.empty_state_text || 'No available units were found for the selected dates.')}</p>`);
	}

	renderNotice(errors = []) {
		const html = `
			<div class="cbint-booking-directory__notice">
				${errors.map((error) => `<p>${escapeHtml(error)}</p>`).join('')}
			</div>
		`;

		this.$resultsShell.html(html);
	}

	renderResults(response, requestIndex = this.state.requestIndex) {
		const errors = collectResponseErrors(response);
		const resultMode = this.config.result_mode === 'flat' ? 'flat' : 'grouped';
		const hasGroupedResults = Array.isArray(response.groups) && response.groups.length > 0;
		const hasFlatResults = Array.isArray(response.items) && response.items.length > 0;
		let noticeHtml = '';

		if (errors.length > 0) {
			noticeHtml += `
				<div class="cbint-booking-directory__notice">
					${errors.map((error) => `<p>${escapeHtml(error)}</p>`).join('')}
				</div>
			`;
		}

		if (resultMode === 'flat') {
			if (!hasFlatResults) {
				noticeHtml += `<p class="cbint-booking-directory__empty">${escapeHtml(this.config.empty_state_text || 'No available units were found for the selected dates.')}</p>`;
				this.$resultsShell.html(noticeHtml);
				return;
			}

			this.renderFlatResults(response.items, noticeHtml, requestIndex);
			return;
		}

		if (!hasGroupedResults) {
			noticeHtml += `<p class="cbint-booking-directory__empty">${escapeHtml(this.config.empty_state_text || 'No available units were found for the selected dates.')}</p>`;
			this.$resultsShell.html(noticeHtml);
			return;
		}

		this.renderGroupedResults(response.groups, noticeHtml, requestIndex);
	}

	runTaskQueue(tasks = [], { concurrency = 3 } = {}) {
		if (!Array.isArray(tasks) || tasks.length === 0) {
			return Promise.resolve([]);
		}

		const queue = tasks.filter((task) => typeof task === 'function');
		const results = new Array(queue.length);
		const safeConcurrency = Math.max(1, Number.parseInt(concurrency, 10) || 1);
		let nextIndex = 0;
		let activeCount = 0;
		let completedCount = 0;

		return new Promise((resolve) => {
			const launchNext = () => {
				while (activeCount < safeConcurrency && nextIndex < queue.length) {
					const taskIndex = nextIndex;
					const task = queue[taskIndex];

					nextIndex += 1;
					activeCount += 1;

					Promise.resolve()
						.then(() => task())
						.then((result) => {
							results[taskIndex] = typeof result === 'string' ? result : '';
						})
						.catch(() => {
							results[taskIndex] = '';
						})
						.finally(() => {
							activeCount -= 1;
							completedCount += 1;

							if (completedCount >= queue.length) {
								resolve(results.filter(Boolean));
								return;
							}

							launchNext();
						});
				}
			};

			launchNext();
		});
	}

	renderFlatResults(items = [], noticeHtml = '', requestIndex = this.state.requestIndex) {
		const tasks = items.map((item) => () => this.renderRoomCard(item, this.config));

		this.runTaskQueue(tasks, { concurrency: 3 })
			.then((cards) => {
				if (requestIndex !== this.state.requestIndex) {
					return;
				}

				if (cards.length === 0) {
					this.renderNotice(['Unable to render availability right now.']);
					return;
				}

				const html = `
					${noticeHtml}
					<div class="cbint-booking-directory__results cbint-booking-directory__results--flat">
						${cards.join('')}
					</div>
				`;

				this.$resultsShell.html(html);
				this.updateBookingDates();
			})
			.catch(() => {
				if (requestIndex !== this.state.requestIndex) {
					return;
				}

				this.renderNotice(['Unable to render availability right now.']);
			});
	}

	renderGroupedResults(groups = [], noticeHtml = '', requestIndex = this.state.requestIndex) {
		const tasks = groups.map((group) => () => this.renderGroup(group));

		this.runTaskQueue(tasks, { concurrency: 2 })
			.then((renderedGroups) => {
				if (requestIndex !== this.state.requestIndex) {
					return;
				}

				if (renderedGroups.length === 0) {
					this.renderNotice(['Unable to render availability right now.']);
					return;
				}

				const html = `
					${noticeHtml}
					<div class="cbint-booking-directory__results cbint-booking-directory__results--grouped">
						${renderedGroups.join('')}
					</div>
				`;

				this.$resultsShell.html(html);
				this.updateBookingDates();
			})
			.catch(() => {
				if (requestIndex !== this.state.requestIndex) {
					return;
				}

				this.renderNotice(['Unable to render availability right now.']);
			});
	}

	renderGroup(group) {
		const source = group?.source || {};
		const sourceLabel = source.directory_display_label || source.post_title || '';
		const property = group?.property || {};
		const rooms = Array.isArray(group?.rooms) ? group.rooms : [];
		const staySummary = this.getStaySummary(property);
		const cardOptions = {
			...this.config,
			show_source_title: false,
			show_property_name: false,
			show_property_id: false,
			show_date_summary: false,
		};

		const tasks = rooms.map((room) => () => this.renderRoomCard({ source, property, room }, cardOptions));

		return this.runTaskQueue(tasks, { concurrency: 3 }).then(
			(cards) => `
				<section class="cbint-booking-directory__group">
					${this.config.show_source_title && sourceLabel ? `<h3 class="cbint-booking-directory__group-title">${escapeHtml(sourceLabel)}</h3>` : ''}
					${this.config.show_property_name && property.property_name ? `<p class="cbint-booking-directory__group-subtitle">${escapeHtml(property.property_name)}</p>` : ''}
					${this.config.show_property_id && property.property_id ? `<p class="cbint-booking-directory__group-subtitle">${escapeHtml(`Property ID: ${property.property_id}`)}</p>` : ''}
					${this.config.show_date_summary && staySummary ? `<p class="cbint-booking-directory__group-subtitle">${escapeHtml(staySummary.rangeLabel)}</p>` : ''}
					<div class="cbint-booking-directory__group-rooms">
						${cards.join('')}
					</div>
				</section>
			`
		);
	}

	renderRoomCard(item, options = {}) {
		return request({
			type: 'POST',
			dataType: 'html',
			data: buildBookingDirectoryRoomCardRequestData(item, options),
		}).then((roomCardMarkup) => roomCardMarkup);
	}

	getStaySummary(property = {}) {
		return buildBookingStaySummary({
			checkin: property.checkin || '',
			checkout: property.checkout || '',
		});
	}

	updateBookingDates() {
		syncBookingDateSelection(this);
	}

	resetCart() {
		resetBookingReservationState({
			$roomsCart: this.$roomsCart,
			$goStep2: this.$goStep2,
			$billCart: this.$billCart,
			$roomsInvoice: this.$roomsInvoice,
			$reservationForm: this.$reservationForm,
			placeholderText: BOOKING_REVIEW_PLACEHOLDER_TEXT,
			clearReservationFields: ['propertyID', 'bookingSourcePostId'],
		});
	}

	getFeeMap() {
		return this.state.feeMap || {};
	}

	buildReviewExtraFields({ invoiceData }) {
		const sourceContext = buildCanonicalBookingSourceContext(invoiceData);
		const dateRange = this.getSelectedDateRange() || {};

		return {
			startDate: dateRange.checkin || '',
			endDate: dateRange.checkout || '',
			propertyID: sourceContext.propertyId || '',
			bookingSourcePostId: sourceContext.sourcePostId || '',
		};
	}

	buildReservationBookingData({ invoiceData }) {
		const sourceContext = buildCanonicalBookingSourceContext(invoiceData);

		return {
			propertyId: sourceContext.propertyId || '',
			bookingSourcePostId: sourceContext.sourcePostId || '',
			sourceMode: this.config.source_mode,
			sourceIds: sourceContext.sourcePostIds,
		};
	}

	getPrimaryCheckoutPostId(invoiceData = {}) {
		const sourceContext = buildCanonicalBookingSourceContext(invoiceData);

		return Number(sourceContext.sourcePostId || this.$reservationForm.find('input[name="bookingSourcePostId"]').val() || 0);
	}

	validateReservationBooking({ invoiceData, booking }) {
		const sourceContext = buildCanonicalBookingSourceContext(invoiceData, {
			bookingSourcePostId: booking?.source?.bookingSourcePostId || '',
			propertyId: booking?.source?.propertyId || '',
		});

		if (sourceContext.sourcePostIds.length > 1 || sourceContext.propertyIds.length > 1) {
			return 'Please complete one reservation per booking source in Booking Directory.';
		}

		if (!sourceContext.sourcePostId || !sourceContext.propertyId) {
			return 'We could not resolve the selected booking source for this reservation.';
		}

		return '';
	}
}

export function initBookingDirectoryWidgets() {
	const $ = getJQuery();

	$('[data-cbint-booking-directory]').each((_, root) => {
		const runtime = new BookingDirectoryRuntime(root);
		runtime.init();
	});
}
