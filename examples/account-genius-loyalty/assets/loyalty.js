/**
 * Loyalty points view and dashboard widget for the Account Genius customer panel.
 *
 * Plain JavaScript, no build: the panel hands its Vue, components and helpers to every callback
 * pushed to window.accountGeniusAddons (callbacks pushed before the panel loads run when it does).
 * Components are written with render functions (h), since the panel ships the Vue runtime only.
 */
( window.accountGeniusAddons = window.accountGeniusAddons || [] ).push( function ( ag ) {
	var h = ag.vue.h;
	var ui = ag.ui;
	var __ = ag.i18n.__;
	var sprintf = ag.i18n.sprintf;

	/** The points card: its colors come from the appearance editor (component "Loyalty card"). */
	function card( points ) {
		return h(
			'div',
			{
				'data-ag-component': 'loyalty-card',
				style: {
					background: 'var(--ag-loyalty-bg)',
					color: 'var(--ag-loyalty-text)',
					borderRadius: 'var(--ag-card-radius)',
					padding: 'var(--ag-card-padding)',
				},
			},
			[
				h( 'p', { style: { margin: 0, opacity: 0.85, fontSize: '0.875rem' } }, __( 'Your points', 'account-genius-loyalty' ) ),
				h( 'p', { style: { margin: '0.25rem 0 0', fontSize: '2.25rem', fontWeight: 700, lineHeight: 1.1 } }, String( points ) ),
			]
		);
	}

	var LoyaltyView = {
		name: 'LoyaltyView',
		setup: function () {
			var resource = ag.useResource( function () {
				return ag.request( 'GET', 'customer/loyalty' );
			} );

			return function () {
				var data = resource.data.value;

				return h( 'div', { 'data-ag-view': 'loyalty', style: { display: 'flex', flexDirection: 'column', gap: '1.5rem' } }, [
					h( ui.AgPageHeader, { title: __( 'Loyalty points', 'account-genius-loyalty' ), description: __( 'One point for each unit spent on completed orders.', 'account-genius-loyalty' ) } ),
					h(
						ui.ViewState,
						{ loading: resource.loading.value, error: resource.error.value, onRetry: resource.reload },
						{
							default: function () {
								if ( ! data ) {
									return null;
								}

								return [
									card( data.points ),
									data.history.length
										? h( ui.AgCard, { title: __( 'History', 'account-genius-loyalty' ) }, {
												default: function () {
													return h( ui.AgDescriptionList, {
														items: data.history.map( function ( entry ) {
															return { label: entry.label + ( entry.date ? ' · ' + entry.date : '' ), value: sprintf( __( '+%d points', 'account-genius-loyalty' ), entry.points ) };
														} ),
													} );
												},
										  } )
										: h( ui.AgEmptyState, { icon: 'cart', title: __( 'No points yet', 'account-genius-loyalty' ), description: __( 'Completed orders earn points.', 'account-genius-loyalty' ) } ),
								];
							},
						}
					),
				] );
			};
		},
	};

	var LoyaltyWidget = {
		name: 'LoyaltyWidget',
		setup: function () {
			var resource = ag.useResource( function () {
				return ag.request( 'GET', 'customer/loyalty' );
			} );

			return function () {
				return resource.data.value ? card( resource.data.value.points ) : h( ui.AgSkeleton, { height: '6rem', rounded: 'card' } );
			};
		},
	};

	ag.registerRoute( 'loyalty', LoyaltyView );
	ag.registerWidget( 'loyalty', LoyaltyWidget );
} );
