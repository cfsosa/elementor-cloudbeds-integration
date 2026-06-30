// import 'jquery';
// import 'jquery-lazy';

jQuery(document).ready(function($){
	let currentTransactionId = 0;

	function escapeHtml(value) {
		return String(value === undefined || value === null ? '' : value)
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;')
			.replace(/'/g, '&#039;');
	}

	function renderSummary(summary) {
		if (!Array.isArray(summary) || !summary.length) {
			return '<p>No summary available.</p>';
		}

		return summary.map(item => `
			<div class="cbint-summary-card">
				<div class="cbint-summary-card__label">${escapeHtml(item.label || '')}</div>
				<div class="cbint-summary-card__value">${escapeHtml(item.value || '—')}</div>
			</div>
		`).join('');
	}

	function renderEvents(events) {
		if (!Array.isArray(events) || !events.length) {
			return '<p>No recent events recorded.</p>';
		}

		return `<div class="cbint-event-list">${events.map(event => `
			<div class="cbint-event-item">
				<div class="cbint-event-item__meta">
					<strong>${escapeHtml(event.event_type || 'event')}</strong>
					<span>${escapeHtml(event.source_label || event.event_source || 'system')}</span>
					<span>${escapeHtml(event.created_at || '')}</span>
				</div>
				<div class="cbint-event-item__meta">
					<span>Payment: ${escapeHtml(event.internal_status || 'unknown')}</span>
					<span>Gateway: ${escapeHtml(event.gateway_status || '—')}</span>
					<span>Reservation: ${escapeHtml(event.reservation_status || 'pending')}</span>
				</div>
				${event.outcome ? `<div class="cbint-event-item__outcome">${escapeHtml(event.outcome)}</div>` : ''}
				<pre class="cbint-event-item__payload">${escapeHtml(event.payload || '')}</pre>
			</div>
		`).join('')}</div>`;
	}

	function renderFooterActions(actions) {
		if (!actions || !actions.manual_sync || !actions.manual_sync.available) {
			return '';
		}

		return `<button type="button" class="button button-primary" id="trx-manual-sync">${escapeHtml(actions.manual_sync.label || 'Retry payment sync')}</button>`;
	}

	function setStatusMessage(message, type = 'success') {
		const $box = $('#trx-status-message');
		$box.removeClass('is-success is-error').addClass(type === 'error' ? 'is-error' : 'is-success').text(message).show();
	}

	function clearStatusMessage() {
		$('#trx-status-message').hide().text('').removeClass('is-success is-error');
	}

	function renderTransactionDetails(data) {
		$('#trx-summary').html(renderSummary(data.summary || []));
		$('#trx-events').html(renderEvents(data.events || []));
		$('#trx-booking').text(data.booking || 'No booking payload recorded.');
		$('#trx-payload').text(data.payload || 'No raw payload recorded.');
		$('#trx-reservation-response').text(data.reservation_response || 'No reservation response recorded.');
		$('#trx-footer-actions').html(renderFooterActions(data.actions || {}));
		$('#trx-content').show();
	}

	function loadTransactionDetails(transactionId) {
		currentTransactionId = transactionId;
		clearStatusMessage();
		$('#trx-loading').show();
		$('#trx-content').hide();
		$('#trx-modal').fadeIn(200);

		$.ajax({
			type: 'GET',
			url: ajax_cbint.ajax_url,
			data: {
				action: 'cbint_get_transaction_details',
				nonce: ajax_cbint.nonce,
				transaction_id: transactionId,
			},
			dataType: 'json'
		}).done(function(response) {
			if (!response.success || !response.data) {
				setStatusMessage((response.data && response.data.message) || 'Unable to load transaction details.', 'error');
				return;
			}

			renderTransactionDetails(response.data);
		}).fail(function(xhr) {
			const message = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message
				? xhr.responseJSON.data.message
				: 'Unable to load transaction details.';
			setStatusMessage(message, 'error');
		}).always(function() {
			$('#trx-loading').hide();
		});
	}

	function retryPaymentSync(transactionId) {
		if (!transactionId) {
			setStatusMessage('No transaction selected for manual sync.', 'error');
			return;
		}

		clearStatusMessage();
		$('#trx-manual-sync').prop('disabled', true).text('Syncing...');

		$.ajax({
			type: 'POST',
			url: ajax_cbint.ajax_url,
			data: {
				action: 'cbint_admin_retry_payment_sync',
				nonce: ajax_cbint.nonce,
				transaction_id: transactionId,
			},
			dataType: 'json'
		}).done(function(response) {
			if (!response.success || !response.data) {
				setStatusMessage((response.data && response.data.message) || 'Unable to sync transaction.', 'error');
				if (response.data && response.data.payload) {
					renderTransactionDetails(response.data.payload);
				}
				return;
			}

			if (response.data.payload) {
				renderTransactionDetails(response.data.payload);
			}

			setStatusMessage(response.data.message || 'Payment sync completed.');
		}).fail(function(xhr) {
			const data = xhr.responseJSON && xhr.responseJSON.data ? xhr.responseJSON.data : {};

			if (data.payload) {
				renderTransactionDetails(data.payload);
			}

			setStatusMessage(data.message || 'Unable to sync transaction.', 'error');
		}).always(function() {
			const $button = $('#trx-manual-sync');
			$button.prop('disabled', false).text($button.data('label') || 'Retry payment sync');
		});
	}

	$(document).on('click', '.trx-info-btn', function() {
		loadTransactionDetails($(this).data('transactionId'));
	});

	$(document).on('click', '#trx-manual-sync', function() {
		const $button = $(this);
		$button.data('label', $button.text());
		retryPaymentSync(currentTransactionId);
	});

	$('#trx-close').on('click', function(){
		$('#trx-modal').fadeOut(200);
		clearStatusMessage();
		currentTransactionId = 0;
		$('#trx-footer-actions').empty();
	});

});
