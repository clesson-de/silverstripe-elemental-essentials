<% if $HasMedia %>
    <div class="ee__media">
        <% if $IsImage && $DisplayImage %>
            <img src="$DisplayImage.URL.ATT" width="$DisplayImage.Width" height="$DisplayImage.Height" alt="$AltText.ATT" loading="lazy" decoding="async">
        <% else_if $IsVideo && $Video.Exists %>
            <video controls playsinline preload="metadata">
                <source src="$Video.URL.ATT" type="$Video.MimeType.ATT">
                <a href="$Video.URL.ATT"><%t Clesson\ElementalEssentials\Common.DOWNLOAD_VIDEO 'Download video' %></a>
            </video>
        <% else_if $IsAudio && $Audio.Exists %>
            <audio controls preload="metadata">
                <source src="$Audio.URL.ATT" type="$Audio.MimeType.ATT">
                <a href="$Audio.URL.ATT"><%t Clesson\ElementalEssentials\Common.DOWNLOAD_AUDIO 'Download audio' %></a>
            </audio>
        <% end_if %>
    </div>
<% end_if %>
