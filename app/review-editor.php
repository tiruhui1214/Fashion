<?php if ($eligible && !$reviewLocked): ?>
    <?php if ($own): ?>
        <details class="review-editor" data-review-editor <?= ($old['action'] ?? '') === 'review' && (int) ($old['product_id'] ?? 0) === $pid ? 'open' : '' ?>>
            <summary>Edit review</summary>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data" class="form-grid narrow"><?= token() ?><input type="hidden"
                name="action" value="review"><input type="hidden" name="product_id" value="<?= $pid ?>">
            <fieldset class="rating-field">
                <legend>Your rating</legend>
                <div class="rating-stars"><?php for ($i = 5; $i >= 1; $i--): ?><label class="rating-choice"><input type="radio"
                                name="rating" value="<?= $i ?>" required
                                <?= (int) ($old['rating'] ?? $own['rating'] ?? 5) === $i ? 'checked' : '' ?>><span
                                aria-hidden="true">★</span><span class="sr-only"><?= $i ?>
                                <?= $i === 1 ? 'star' : 'stars' ?></span></label><?php endfor; ?></div>
            </fieldset><label>Your review<textarea name="comment" maxlength="1500"
                    required><?= old('comment', $own['comment'] ?? '') ?></textarea></label>
            <input type="hidden" name="review_id" value="<?= (int) ($own['id'] ?? 0) ?>">
            <?php if ($ownPhoto || review_photo_upload_enabled()): ?>
                <fieldset class="review-photo-field" data-review-photo>
                    <legend>Review photo (optional)</legend>
                    <?php if ($ownPhoto): ?>
                        <img class="review-photo-thumb" src="<?= e(review_photo_url($ownPhoto)) ?>" alt="Current review photo"
                            width="96" height="96">
                        <label class="checkbox"><input type="checkbox" name="remove_review_photo" value="1"> Remove current
                            photo</label>
                    <?php endif; ?>
                    <?php if (review_photo_upload_enabled()): ?>
                        <label><?= $ownPhoto ? 'Choose replacement photo' : 'Choose a photo' ?><input type="file" name="review_photo"
                                accept="image/jpeg,image/png,image/webp" aria-describedby="review-photo-limits"></label>
                        <small id="review-photo-limits">One JPG, PNG or WebP, up to 5 MB and 16 megapixels. Review photos are
                            public.</small>
                        <img class="review-photo-thumb" alt="Selected review photo preview" width="96" height="96"
                            data-review-photo-preview hidden>
                    <?php endif; ?>
                </fieldset>
            <?php endif; ?>
            <div class="review-editor-actions">
                <button class="btn"><?= $own ? 'Update review' : 'Save review' ?></button>
                <?php if ($own): ?><button type="button" class="text-button" data-review-edit-cancel
                        hidden>Cancel</button><?php endif; ?>
            </div>
        </form>
        <?php if ($own): ?>
        </details><?php endif; ?>
<?php endif; ?>
<?php if ($own): ?>
    <form method="post" data-confirm="Delete your review?"><?= token() ?><input type="hidden" name="action"
            value="review_delete"><input type="hidden" name="product_id" value="<?= $pid ?>"><input type="hidden"
            name="review_id" value="<?= (int) $own['id'] ?>"><button class="text-button">Delete my review</button></form>
<?php endif; ?>