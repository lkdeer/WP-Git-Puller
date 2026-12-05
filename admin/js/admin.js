document.addEventListener( 'DOMContentLoaded', function () {
	var AUTO_COPY_FLAG = 'wp_git_puller_auto_copy_pubkey';

	function copyField( target, onDone ) {
		if ( ! target ) {
			return;
		}

		var finish = function ( ok ) {
			if ( onDone ) {
				onDone( ok );
			}
		};

		if ( navigator.clipboard && navigator.clipboard.writeText ) {
			navigator.clipboard.writeText( target.value ).then( function () {
				finish( true );
			} ).catch( function () {
				target.select();
				finish( document.execCommand( 'copy' ) );
			} );
		} else {
			target.select();
			finish( document.execCommand( 'copy' ) );
		}
	}

	var forms = document.querySelectorAll( '.wp-git-puller form' );

	Array.prototype.forEach.call( forms, function ( form ) {
		form.addEventListener( 'submit', function ( event ) {
			var button = event.submitter || document.activeElement;
			if ( ! button || ! button.dataset || ! button.dataset.confirm ) {
				return;
			}

			if ( ! window.confirm( button.dataset.confirm ) ) {
				event.preventDefault();
			}
		} );
	} );

	var keyHidden = document.querySelector( 'input[name="wp_git_puller_key"]' );
	if ( keyHidden && keyHidden.form ) {
		keyHidden.form.addEventListener( 'submit', function () {
			try {
				window.sessionStorage.setItem( AUTO_COPY_FLAG, '1' );
			} catch ( e ) {}
		} );
	}

	var copyButtons = document.querySelectorAll( '[data-copy-target]' );

	Array.prototype.forEach.call( copyButtons, function ( button ) {
		button.addEventListener( 'click', function () {
			var target = document.getElementById( button.getAttribute( 'data-copy-target' ) );
			if ( ! target ) {
				return;
			}

			var original = button.textContent;
			copyField( target, function ( ok ) {
				button.textContent = ok ? '已复制' : '复制失败';
				window.setTimeout( function () {
					button.textContent = original;
				}, 1500 );
			} );
		} );
	} );


	var selfRepoField = document.getElementById( 'wp_git_puller_self_repo_url' );
	var selfRadios = document.querySelectorAll( 'input[name="self_channel"][data-repo]' );

	Array.prototype.forEach.call( selfRadios, function ( radio ) {
		radio.addEventListener( 'change', function () {
			if ( radio.checked && selfRepoField ) {
				selfRepoField.value = radio.getAttribute( 'data-repo' );
			}
		} );
	} );

	var pending = false;
	try {
		pending = window.sessionStorage.getItem( AUTO_COPY_FLAG ) === '1';
		window.sessionStorage.removeItem( AUTO_COPY_FLAG );
	} catch ( e ) {}

	var pubField = document.getElementById( 'wp_git_puller_public_key' );
	if ( pending && pubField && pubField.value ) {
		var hasError = document.querySelector( '.wp-git-puller .notice-error' );
		if ( ! hasError ) {
			var copyButton = document.querySelector( '[data-copy-target="wp_git_puller_public_key"]' );
			var original = copyButton ? copyButton.textContent : '';

			pubField.focus();
			pubField.select();

			copyField( pubField, function ( ok ) {
				if ( copyButton ) {
					copyButton.textContent = ok ? '已自动复制' : '请手动复制';
					window.setTimeout( function () {
						copyButton.textContent = original;
					}, 3000 );
				}
			} );
		}
	}
} );
