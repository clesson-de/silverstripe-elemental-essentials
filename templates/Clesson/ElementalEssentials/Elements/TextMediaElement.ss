<% require css('clesson-de/silverstripe-elemental-essentials:client/frontend/dist/bundle.css') %>
<% require javascript('clesson-de/silverstripe-elemental-essentials:client/frontend/dist/bundle.js') %>
<div class="ee ee--text-media">
    <% include Clesson\ElementalEssentials\Includes\Title %>
    <div class="ee__layout ee__layout--$MediaPosition.ATT<% if not $HasMedia %> ee__layout--text-only<% end_if %>">
        <% if $MediaFirst %>
            <% include Clesson\ElementalEssentials\Includes\TextMedia %>
        <% end_if %>
        <div class="ee__text">$Body</div>
        <% if not $MediaFirst %>
            <% include Clesson\ElementalEssentials\Includes\TextMedia %>
        <% end_if %>
    </div>
</div>
