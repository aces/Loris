<div id="tabs" style="background: white">
    <div class="hidden-xs hidden-sm">
        <ul class="nav nav-tabs">
            {foreach from=$StatsTabs item=tab name=tabs}
            <li class="statsTab{if $smarty.foreach.tabs.first} active onLoad{/if}">
                <a class="statsTabLink" value="{$baseurl|default}/{$tab.ModuleName}/{$tab.SubModuleName}/?dynamictabs=dynamictabs">{$tab.Description}</a>
            </li>
            {/foreach}
        </ul>
    </div>
    <div class="visible-xs visible-sm panel panel-primary">
        <div class="panel-heading" onclick="toggleTabs()">
            <label id="hiddenTabs">{dgettext('statistics', 'General Description')}</label>
            <span class="pull-right" id="down">{icon name="chevronDown" size=20}</span>
            <span class="pull-right" id="up" style="display:none">{icon name="chevronUp" size=20}</span>
        </div>
        <ul class="list-group" style="display:none" id="tabsContent">
            {foreach from=$StatsTabs item=tab}
            <li class="statsTab list-group-item">
                <a class="statsTabLink" value="{$baseurl|default}/{$tab.ModuleName}/{$tab.SubModuleName}/?dynamictabs=dynamictabs">{$tab.Description}</a>
            </li>
            {/foreach}
        </ul>
    </div>
    <div class="tab-content">
        <div class="tab-pane active">
        </div>
    </div>
</div>
