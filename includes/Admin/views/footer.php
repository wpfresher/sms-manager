<?php
/**
 * Closes the SMS Manager screen opened by `views/header.php`, with the sidebar when the screen has one.
 *
 * @var bool $sidebar Whether to print the sidebar.
 *
 * @since 2.0.0
 * @package SMSManager
 */

defined( 'ABSPATH' ) || exit; // Exit if accessed directly.
?>
				</div>
				<?php
				if ( $sidebar ) {
					require __DIR__ . '/sidebar.php';
				}
				?>
			</div>
		</div>
	</div>
</div>
