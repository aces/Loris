<div class="list-group">
    {foreach from=$starredqueries item=query}
        <a href="{$baseURL}/dataquery/?queryID={$query->queryID}" class="list-group-item">
            <span style="display: inline-block; width: 2.5em; text-align: center; color: black; --icon-fill: yellow">{icon name="star" class="loris-icon-filled"}</span>
            {$query->name}
        </a>
    {/foreach}
</div>
