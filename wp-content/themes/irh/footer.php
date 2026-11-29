<?php
/**
 * Footer, plus the sign-in and "are you sure?" dialogs.
 */
$irh_signin_message = irh_signin_message();
$irh_here           = home_url( remove_query_arg( [ 'signin', 'removed' ] ) );
?>
</main>

<footer class="site-footer">
	<div class="wrap">
		<p class="site-footer-title">Independent Research in History</p>
		<p><?php echo esc_html( IRH_PROJECT_TITLE ); ?>, by <?php echo esc_html( IRH_PROJECT_AUTHOR ); ?>.</p>
		<p><a href="<?php echo esc_url( home_url( '/#blog' ) ); ?>">Blog</a> <span aria-hidden="true">·</span> <a href="<?php echo esc_url( irh_url( 'about' ) ); ?>">About</a> <span aria-hidden="true">·</span> <a href="<?php echo esc_url( irh_url( 'sources' ) ); ?>">Sources</a></p>
	</div>
</footer>

<?php if ( ! irh_can_edit() ) : ?>
<dialog class="dialog" id="signin-dialog" aria-labelledby="signin-title"<?php echo $irh_signin_message ? ' data-open-on-load' : ''; ?>>
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<h2 id="signin-title">Sign in as Lilly</h2>
		<?php if ( $irh_signin_message ) : ?>
			<p class="dialog-message" role="alert"><?php echo esc_html( $irh_signin_message ); ?></p>
		<?php endif; ?>
		<input type="hidden" name="action" value="irh_signin">
		<input type="hidden" name="redirect_to" value="<?php echo esc_url( $irh_here ); ?>">
		<input type="text" name="username" value="<?php echo esc_attr( IRH_AUTHOR_LOGIN ); ?>" autocomplete="username" hidden>
		<label class="field">
			<span class="field-label">Password</span>
			<input type="password" name="pwd" autocomplete="current-password" required autofocus>
		</label>
		<div class="dialog-buttons">
			<button type="button" class="btn" data-close-dialog>Cancel</button>
			<button type="submit" class="btn btn-blue">Sign in</button>
		</div>
	</form>
</dialog>
<?php else : ?>
<dialog class="dialog" id="delete-dialog" aria-labelledby="delete-title">
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<h2 id="delete-title">Are you sure?</h2>
		<p>“<span data-delete-title></span>” will be removed from the blog.</p>
		<input type="hidden" name="action" value="irh_delete_post">
		<input type="hidden" name="post_id" value="">
		<input type="hidden" name="_wpnonce" value="">
		<div class="dialog-buttons">
			<button type="button" class="btn" data-close-dialog autofocus>Cancel</button>
			<button type="submit" class="btn btn-danger-solid">Yes, remove it</button>
		</div>
	</form>
</dialog>
<?php endif; ?>

<?php wp_footer(); ?>
</body>
</html>
