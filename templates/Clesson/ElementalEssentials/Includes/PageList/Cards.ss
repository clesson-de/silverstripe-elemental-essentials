<% if $Items %>
    <ul class="ee__pages ee__pages--cards">
        <% loop $Items %>
            <li class="ee__page ee__card<% if $IsCurrent %> ee__page--current<% end_if %>">
                <% if $Up.ShowImage && $Image %>
                    <img class="ee__card-image" src="$Image.Fill(640,400).URL.ATT" width="640" height="400" alt="" loading="lazy" decoding="async">
                <% end_if %>
                <div class="ee__page-body">
                    <h3 class="ee__page-title"><a class="ee__card-link" href="$Page.Link.ATT"<% if $IsCurrent %> aria-current="page"<% end_if %>>$Page.MenuTitle.XML</a></h3>
                    <% if $Up.ShowSummary && $Summary %>
                        <p class="ee__page-summary">$Summary.XML</p>
                    <% end_if %>
                </div>
            </li>
        <% end_loop %>
    </ul>
<% end_if %>
