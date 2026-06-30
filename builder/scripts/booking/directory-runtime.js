import {
	collectResponseErrors,
	escapeHtml,
	formatNumber,
	getJQuery,
	readElementConfig,
	request,
	updateUrlParams,
} from './shared';

class BookingDirectoryRuntime {
	constructor(root) {
		this.$ = getJQuery();
		this.$root = this.$(root);
		this.config = readElementConfig(this.$root);
		this.$form = this.$root.find('[data-role="directory-search-form"]').first();
		this.$checkin = this.$root.find('[data-role="directory-checkin"]').first();
		this.$checkout = this.$root.find('[data-role="directory-checkout"]').first();
		this.$submit = this.$root.find('[data-role="directory-submit"]').first();
		this.$resultsShell = this.$root.find('[data-role="directory-results-shell"]').first();
	}

	init() {
		if (!this.$form.length) {
			return;
		}

		this.$form.on('submit', (event) => {
			event.preventDefault();
			this.runSearch();
		});
	}

	runSearch() {
		const sourceIds = Array.isArray(this.config.source_ids) ? this.config.source_ids : [];
		const checkin = this.$checkin.val();
		const checkout = this.$checkout.val();

		if (!sourceIds.length) {
			this.renderEmptyState();
			return;
		}

		if (!checkin || !checkout) {
			this.renderNotice(['Please select both check-in and check-out dates.']);
			return;
		}

		this.setLoadingState();
		this.$root.addClass('is-loading');
		this.$submit.prop('disabled', true).addClass('disabled');
		updateUrlParams({
			cbint_directory_widget: this.config.widget_id || '',
			cbint_directory_checkin: checkin,
			cbint_directory_checkout: checkout,
		});

		request({
			data: {
				action: 'get_available_room_types_directory',
				checkin,
				checkout,
				source_ids: sourceIds,
			},
		})
			.done((response) => {
				if (response?.success === false) {
					const errorMessage = response?.data?.error || 'Unable to load availability right now.';
					this.renderNotice([errorMessage]);
					return;
				}

				this.renderResults(response || {});
			})
			.fail(() => {
				this.renderNotice(['Unable to load availability right now.']);
			})
			.always(() => {
				this.$root.removeClass('is-loading');
				this.$submit.prop('disabled', false).removeClass('disabled');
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

	renderResults(response) {
		const errors = collectResponseErrors(response);
		const resultMode = this.config.result_mode === 'flat' ? 'flat' : 'grouped';
		const hasGroupedResults = Array.isArray(response.groups) && response.groups.length > 0;
		const hasFlatResults = Array.isArray(response.items) && response.items.length > 0;
		let html = '';

		if (errors.length > 0) {
			html += `
				<div class="cbint-booking-directory__notice">
					${errors.map((error) => `<p>${escapeHtml(error)}</p>`).join('')}
				</div>
			`;
		}

		if (resultMode === 'flat') {
			if (!hasFlatResults) {
				html += `<p class="cbint-booking-directory__empty">${escapeHtml(this.config.empty_state_text || 'No available units were found for the selected dates.')}</p>`;
				this.$resultsShell.html(html);
				return;
			}

			html += `
				<div class="cbint-booking-directory__results cbint-booking-directory__results--flat">
					${response.items.map((item) => this.renderRoomCard(item, this.config)).join('')}
				</div>
			`;
			this.$resultsShell.html(html);
			return;
		}

		if (!hasGroupedResults) {
			html += `<p class="cbint-booking-directory__empty">${escapeHtml(this.config.empty_state_text || 'No available units were found for the selected dates.')}</p>`;
			this.$resultsShell.html(html);
			return;
		}

		html += `
			<div class="cbint-booking-directory__results cbint-booking-directory__results--grouped">
				${response.groups.map((group) => this.renderGroup(group)).join('')}
			</div>
		`;

		this.$resultsShell.html(html);
	}

	renderGroup(group) {
		const source = group?.source || {};
		const sourceLabel = source.directory_display_label || source.post_title || '';
		const property = group?.property || {};
		const rooms = Array.isArray(group?.rooms) ? group.rooms : [];
		const cardOptions = {
			...this.config,
			show_source_title: false,
			show_property_name: false,
			show_property_id: false,
			show_date_summary: false,
		};

		return `
			<section class="cbint-booking-directory__group">
				${this.config.show_source_title && sourceLabel ? `<h3 class="cbint-booking-directory__group-title">${escapeHtml(sourceLabel)}</h3>` : ''}
				${this.config.show_property_name && property.property_name ? `<p class="cbint-booking-directory__group-subtitle">${escapeHtml(property.property_name)}</p>` : ''}
				${this.config.show_property_id && property.property_id ? `<p class="cbint-booking-directory__group-subtitle">${escapeHtml(`Property ID: ${property.property_id}`)}</p>` : ''}
				${this.config.show_date_summary && property.checkin && property.checkout ? `<p class="cbint-booking-directory__group-subtitle">${escapeHtml(`${property.checkin} to ${property.checkout}`)}</p>` : ''}
				<div class="cbint-booking-directory__group-rooms">
					${rooms.map((room) => this.renderRoomCard({ source, property, room }, cardOptions)).join('')}
				</div>
			</section>
		`;
	}

	renderRoomCard(item, options = {}) {
		const source = item?.source || {};
		const sourceLabel = source.directory_display_label || source.post_title || '';
		const property = item?.property || {};
		const room = item?.room || {};
		const currency = this.formatCurrency(property.property_currency);
		const lowestRate = this.getLowestRate(room);
		const rateCount = Array.isArray(room.rates) ? room.rates.length : 0;
		const handoffUrl = this.buildHandoffUrl(item);

		return `
			<article class="cbint-booking-directory__card">
				${room.roomTypeName ? `<h3 class="cbint-booking-directory__room-title">${escapeHtml(room.roomTypeName)}</h3>` : ''}
				<div class="cbint-booking-directory__meta">
					${options.show_source_title && sourceLabel ? this.renderMetaItem('Source', sourceLabel) : ''}
					${options.show_property_name && property.property_name ? this.renderMetaItem('Property', property.property_name) : ''}
					${options.show_property_id && property.property_id ? this.renderMetaItem('Property ID', property.property_id) : ''}
					${options.show_date_summary && property.checkin && property.checkout ? this.renderMetaItem('Stay', `${property.checkin} to ${property.checkout}`) : ''}
					${options.show_rate_summary && lowestRate !== null ? this.renderMetaItem('From', currency ? `${currency} ${formatNumber(lowestRate)}` : `${formatNumber(lowestRate)}`, 'cbint-booking-directory__meta-item--price', 'cbint-booking-directory__price-value') : ''}
					${options.show_rate_summary && rateCount > 0 ? this.renderMetaItem('Rates', `${rateCount} ${rateCount === 1 ? 'rate available' : 'rates available'}`, 'cbint-booking-directory__meta-item--rates') : ''}
					${room.maxGuests ? this.renderMetaItem('Max guests', room.maxGuests) : ''}
					${room.roomsAvailable !== undefined ? this.renderMetaItem('Units available', room.roomsAvailable) : ''}
				</div>
				${handoffUrl ? `<div class="cbint-booking-directory__actions"><a class="cbint-booking-directory__handoff" href="${escapeHtml(handoffUrl)}">Continue To Booking</a></div>` : ''}
			</article>
		`;
	}

	renderMetaItem(label, value, itemModifier = '', valueModifier = '') {
		const itemClass = ['cbint-booking-directory__meta-item', itemModifier].filter(Boolean).join(' ');
		const valueClass = ['cbint-booking-directory__meta-value', valueModifier].filter(Boolean).join(' ');

		return `
			<p class="${itemClass}">
				<span class="cbint-booking-directory__meta-label">${escapeHtml(String(label))}</span>
				<span class="${valueClass}">${escapeHtml(String(value))}</span>
			</p>
		`;
	}

	buildHandoffUrl(item) {
		const source = item?.source || {};
		const property = item?.property || {};
		const room = item?.room || {};
		const baseUrl = source.resolved_redirect || source.post_permalink || '';

		if (!baseUrl || !source.post_id) {
			return '';
		}

		const url = new URL(baseUrl, window.location.origin);
		url.searchParams.set('cbint_booking_source', source.post_id);

		if (property.property_id) {
			url.searchParams.set('cbint_booking_property', property.property_id);
		}

		if (room.roomTypeID) {
			url.searchParams.set('cbint_room_type', room.roomTypeID);
		}

		if (property.checkin) {
			url.searchParams.set('checkin', property.checkin);
		}

		if (property.checkout) {
			url.searchParams.set('checkout', property.checkout);
		}

		return url.toString();
	}

	formatCurrency(currency) {
		if (!currency || typeof currency !== 'object') {
			return '';
		}

		return [currency.symbol || currency.currencySymbol || '', currency.code || currency.currencyCode || '']
			.filter(Boolean)
			.join(' ')
			.trim();
	}

	getLowestRate(room) {
		const rates = Array.isArray(room?.rates) ? room.rates : [];
		let best = null;

		rates.forEach((rate) => {
			const value = Number(rate?.roomRate);

			if (Number.isNaN(value)) {
				return;
			}

			if (best === null || value < best) {
				best = value;
			}
		});

		return best;
	}
}

export function initBookingDirectoryWidgets() {
	const $ = getJQuery();

	$('[data-cbint-booking-directory]').each((_, root) => {
		const runtime = new BookingDirectoryRuntime(root);
		runtime.init();
	});
}
