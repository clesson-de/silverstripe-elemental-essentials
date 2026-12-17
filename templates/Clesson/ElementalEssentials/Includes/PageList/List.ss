<% if $Items %>
    <ul class="ee__pages ee__pages--list">
        <% loop $Items %>
            <li class="ee__page<% if $IsCurrent %> ee__page--current<% end_if %>">
                <% if $Up.ShowImage && $Image %>
                    <a class="ee__page-image" href="$Page.Link.ATT" tabindex="-1" aria-hidden="true">
                        <img src="$Image.Fill(480,320).URL.ATT" width="480" height="320" alt="" loading="lazy" decoding="async">
                    </a>
                <% end_if %>
                <div class="ee__page-body">
                    <h3 class="ee__page-title"><a href="$Page.Link.ATT"<% if $IsCurrent %> aria-current="page"<% end_if %>>$Page.MenuTitle.XML</a></h3>
                    <% if $Up.ShowSummary && $Summary %>
                        <p class="ee__page-summary">$Summary.XML</p>
                    <% end_if %>
                </div>
            </li>
        <% end_loop %>
    </ul>
<% end_if %>
