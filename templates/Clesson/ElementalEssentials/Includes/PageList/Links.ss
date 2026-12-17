<% if $Items %>
    <ul class="ee__pages ee__pages--links">
        <% loop $Items %>
            <li class="ee__page<% if $IsCurrent %> ee__page--current<% end_if %>">
                <a href="$Page.Link.ATT"<% if $IsCurrent %> aria-current="page"<% end_if %>>$Page.MenuTitle.XML</a>
                <% if $Up.ShowSummary && $Summary %>
                    <span class="ee__page-summary">$Summary.XML</span>
                <% end_if %>
            </li>
        <% end_loop %>
    </ul>
<% end_if %>
