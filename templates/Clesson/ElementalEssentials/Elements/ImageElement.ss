<% require css('clesson-de/silverstripe-elemental-essentials:client/frontend/dist/bundle.css') %>
<% require javascript('clesson-de/silverstripe-elemental-essentials:client/frontend/dist/bundle.js') %>
<div class="ee ee--image">
    <% include Clesson\ElementalEssentials\Includes\Title %>
    <% if $DisplayImage %>
        <% if $OpenInModal %>
            <a class="ee__trigger" href="$Image.URL.ATT" data-ee-dialog="ee-image-dialog-$ID" aria-label="<%t Clesson\ElementalEssentials\Common.OPEN_IMAGE 'Open original image' %><% if $AltText %>: $AltText.ATT<% end_if %>">
                <img src="$DisplayImage.URL.ATT" width="$DisplayImage.Width" height="$DisplayImage.Height" alt="$AltText.ATT" loading="lazy" decoding="async">
            </a>
            <dialog class="ee__dialog" id="ee-image-dialog-$ID" aria-label="<%t Clesson\ElementalEssentials\Common.ORIGINAL_IMAGE 'Original image' %>">
                <button class="ee__close" type="button" data-ee-close autofocus><%t Clesson\ElementalEssentials\Common.CLOSE 'Close' %></button>
                <img data-ee-src="$Image.URL.ATT" width="$Image.Width" height="$Image.Height" alt="$AltText.ATT">
            </dialog>
        <% else %>
            <img src="$DisplayImage.URL.ATT" width="$DisplayImage.Width" height="$DisplayImage.Height" alt="$AltText.ATT" loading="lazy" decoding="async">
        <% end_if %>
    <% end_if %>
</div>
