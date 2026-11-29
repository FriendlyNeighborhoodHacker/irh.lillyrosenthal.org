<?php
/**
 * Write a new post or edit an existing one. Signed-in only (see functions.php).
 */
$irh_post_id = absint( $_GET['post'] ?? 0 );
$irh_post    = $irh_post_id ? get_post( $irh_post_id ) : null;

if ( $irh_post_id && ( ! $irh_post || $irh_post->post_type !== 'post' || ! current_user_can( 'edit_post', $irh_post_id ) ) ) {
	wp_die( 'That post can’t be edited.', 404 );
}

$irh_editing = (bool) $irh_post;
$irh_title   = $irh_editing ? $irh_post->post_title : '';
$irh_date    = $irh_editing ? substr( $irh_post->post_date, 0, 10 ) : wp_date( 'Y-m-d' );
$irh_minutes = $irh_editing ? (int) get_post_meta( $irh_post_id, 'irh_read_length', true ) : 0;
$irh_content = $irh_editing ? $irh_post->post_content : '';
$irh_tags    = $irh_editing ? implode( ', ', wp_get_post_tags( $irh_post_id, [ 'fields' => 'names' ] ) ) : '';
$irh_works   = $irh_editing ? wp_list_pluck( irh_get_post_sources( $irh_post_id ), 'post_title' ) : [];

get_header();
?>
<section class="write wrap-narrow">
	<header class="page-header">
		<p class="kicker"><?php echo $irh_editing ? 'Editing' : 'New post'; ?></p>
		<h1 class="page-title"><?php echo $irh_editing ? 'Edit post' : 'Write a post'; ?></h1>
	</header>

	<form class="write-form" id="write-form" method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
		<input type="hidden" name="action" value="irh_save_post">
		<input type="hidden" name="post_id" value="<?php echo esc_attr( $irh_post_id ); ?>">
		<?php wp_nonce_field( 'irh_save_post' ); ?>

		<label class="field">
			<span class="field-label">Blog title</span>
			<input class="input-title" type="text" name="title" value="<?php echo esc_attr( $irh_title ); ?>" required>
		</label>

		<div class="field-row">
			<label class="field">
				<span class="field-label">Date published</span>
				<input type="date" name="date" value="<?php echo esc_attr( $irh_date ); ?>" required>
			</label>
			<label class="field">
				<span class="field-label">Read length (minutes)</span>
				<input type="number" name="read_length" min="1" max="999" step="1" inputmode="numeric" value="<?php echo $irh_minutes ? esc_attr( $irh_minutes ) : ''; ?>" placeholder="Automatic">
				<span class="field-hint">Leave blank to estimate it from the word count.</span>
			</label>
		</div>

		<div class="field">
			<label class="field-label" for="irh_content">Blog content</label>
			<?php
			wp_editor( $irh_content, 'irh_content', [
				'textarea_name' => 'content',
				'textarea_rows' => 18,
				'media_buttons' => true,
			] );
			?>
		</div>

		<label class="field">
			<span class="field-label">Tags</span>
			<input type="text" name="tags" value="<?php echo esc_attr( $irh_tags ); ?>" placeholder="automation, job retraining, Kennedy">
			<span class="field-hint">Separate tags with commas.</span>
		</label>

		<fieldset class="works">
			<legend class="field-label">Works cited</legend>

			<ul class="works-list" id="works-list">
				<?php foreach ( $irh_works as $irh_work ) : ?>
					<li>
						<span class="works-text"><?php echo irh_format_citation( $irh_work ); // phpcs:ignore -- escaped in helper ?></span>
						<input type="hidden" name="irh_sources[]" value="<?php echo esc_attr( $irh_work ); ?>">
						<button type="button" class="btn btn-small" data-remove-work>Remove</button>
					</li>
				<?php endforeach; ?>
			</ul>
			<p class="works-empty" id="works-empty"<?php echo $irh_works ? ' hidden' : ''; ?>>No works added yet.</p>

			<div class="works-add">
				<label class="field-label field-label-minor" for="work-input">Add a work</label>
				<textarea id="work-input" rows="2" placeholder="Search works you’ve added before, or type a new citation"></textarea>
				<ul class="works-suggestions" id="work-suggestions" aria-label="Previously added works" hidden></ul>
				<div class="works-add-row">
					<span class="field-hint">Add works one at a time. Put *asterisks* around a title to italicize it.</span>
					<button type="button" class="btn" id="work-add">Add work</button>
				</div>
			</div>
		</fieldset>

		<div class="write-buttons">
			<a class="btn" href="<?php echo esc_url( $irh_editing ? get_permalink( $irh_post_id ) : home_url( '/' ) ); ?>">Cancel</a>
			<button type="submit" class="btn btn-blue btn-large"><?php echo $irh_editing ? 'Update' : 'Post'; ?></button>
		</div>
	</form>
</section>
<?php
get_footer();
