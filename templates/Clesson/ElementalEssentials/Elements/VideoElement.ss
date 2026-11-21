<% require css('clesson-de/silverstripe-elemental-essentials:client/frontend/dist/bundle.css') %>
<% require javascript('clesson-de/silverstripe-elemental-essentials:client/frontend/dist/bundle.js') %>
<div class="ee ee--video" data-ee-play-error="<%t Clesson\ElementalEssentials\Common.PLAY_ERROR 'Playback could not start. Please use the video controls or download the file.' %>">
    <% include Clesson\ElementalEssentials\Includes\Title %>
    <% if $Video.Exists %>
        <% if $IsModal && $DisplayPoster %>
            <a class="ee__trigger" href="$Video.URL.ATT" data-ee-dialog="ee-video-dialog-$ID" aria-label="<%t Clesson\ElementalEssentials\Common.OPEN_VIDEO 'Play video in a modal' %><% if $AltText %>: $AltText.ATT<% end_if %>">
                <img src="$DisplayPoster.URL.ATT" width="$DisplayPoster.Width" height="$DisplayPoster.Height" alt="$AltText.ATT" loading="lazy" decoding="async">
                <span class="ee__play-label" aria-hidden="true"><%t Clesson\ElementalEssentials\Common.PLAY 'Play' %></span>
            </a>
            <dialog class="ee__dialog" id="ee-video-dialog-$ID" aria-label="<%t Clesson\ElementalEssentials\Common.VIDEO 'Video' %>">
                <button class="ee__close" type="button" data-ee-close autofocus><%t Clesson\ElementalEssentials\Common.CLOSE 'Close' %></button>
                <video controls playsinline preload="none" data-ee-src="$Video.URL.ATT" poster="$DisplayPoster.URL.ATT">
                    <a href="$Video.URL.ATT"><%t Clesson\ElementalEssentials\Common.DOWNLOAD_VIDEO 'Download video' %></a>
                </video>
                <p class="ee__status" role="status" data-ee-status></p>
            </dialog>
        <% else %>
            <video controls playsinline preload="metadata"<% if $DisplayPoster %> poster="$DisplayPoster.URL.ATT"<% end_if %><% if $IsDecorative %> muted loop data-ee-decorative<% end_if %>>
                <source src="$Video.URL.ATT" type="$Video.MimeType.ATT">
                <a href="$Video.URL.ATT"><%t Clesson\ElementalEssentials\Common.DOWNLOAD_VIDEO 'Download video' %></a>
            </video>
            <% if $IsDecorative %>
                <button class="ee__playback" type="button" data-ee-playback hidden data-ee-play="<%t Clesson\ElementalEssentials\Common.PLAY 'Play' %>" data-ee-pause="<%t Clesson\ElementalEssentials\Common.PAUSE 'Pause' %>"><%t Clesson\ElementalEssentials\Common.PLAY 'Play' %></button>
                <p class="ee__status" role="status" data-ee-status></p>
            <% end_if %>
        <% end_if %>
        <a class="ee__download" href="$Video.URL.ATT"><%t Clesson\ElementalEssentials\Common.DOWNLOAD_VIDEO 'Download video' %></a>
    <% end_if %>
</div>
