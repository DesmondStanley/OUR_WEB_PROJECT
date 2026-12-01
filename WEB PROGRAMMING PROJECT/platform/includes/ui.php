<?php
/** ui.php - reusable pieces of the interface: icons, avatars, badges and cards. */

function icon(string $name): string
{
    static $paths = [
        'home'     => '<path d="M3 11.5 12 4l9 7.500"/><path d="M5.5 10v10h13V10"/>',
        'grid'     => '<rect x="4" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="4" width="6.5" height="6.5" rx="1.5"/><rect x="4" y="13.5" width="6.5" height="6.5" rx="1.5"/><rect x="13.5" y="13.5" width="6.5" height="6.5" rx="1.5"/>',
        'calendar' => '<rect x="3.5" y="5" width="17" height="15.5" rx="3"/><path d="M3.5 10h17M8 3v4M16 3v4"/>',
        'book'     => '<path d="M12 6.5C10 5 7 4.500 4 5v13.500c3-.5 6 0 8 1.500 2-1.500 5-2 8-1.500V5c-3-.5-6 0-8 1.500Zm0 0V20"/>',
        'chat'     => '<path d="M20 12a8 8 0 0 1-11.500 7.200L4 20.500l1.300-4A8 8 0 1 1 20 12Z"/>',
        'link'     => '<circle cx="8" cy="8" r="3.500"/><circle cx="16.500" cy="16.500" r="3.500"/><path d="m10.700 10.700 3.200 3.200"/>',
        'users'    => '<circle cx="9" cy="8.500" r="3.500"/><path d="M3 20c0-3.500 2.500-5.500 6-5.500s6 2 6 5.500M16 5.500a3.300 3.300 0 0 1 0 6M18 14.800c2 .7 3 2.500 3 5.200"/>',
        'user'     => '<circle cx="12" cy="8" r="4"/><path d="M4.500 20.500c.5-4 3.500-6 7.500-6s7 2 7.500 6"/>',
        'shield'   => '<path d="M12 3.500 19.500 6v5.500c0 4.500-3 7.700-7.500 9-4.500-1.300-7.500-4.500-7.500-9V6Z"/><path d="m8.800 12 2.200 2.200 4.200-4.400"/>',
        'chart'    => '<path d="M4 20h16M7 17v-5M12 17V6M17 17v-8"/>',
        'logout'   => '<path d="M14 4.500H6.500a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2H14M10 12h10m-3.500-3.500L20 12l-3.500 3.500"/>',
        'menu'     => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'moon'     => '<path d="M20 14.500A8 8 0 0 1 9.500 4 8 8 0 1 0 20 14.500Z"/>',
        'search'   => '<circle cx="11" cy="11" r="6.500"/><path d="m16 16 4.500 4.500"/>',
        'pin'      => '<path d="M12 21s6.500-5.500 6.500-11a6.500 6.500 0 0 0-13 0c0 5.500 6.500 11 6.500 11Z"/><circle cx="12" cy="10" r="2.300"/>',
        'clock'    => '<circle cx="12" cy="12" r="8.500"/><path d="M12 7.500V12l3 2"/>',
        'check'    => '<path d="m5 12.500 4.500 4.500L19 7.500"/>',
        'external' => '<path d="M14 4.500h5.500V10M19.500 4.500 11 13M18 14v3.500a2 2 0 0 1-2 2H6.500a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2H10"/>',
        'arrow'    => '<path d="M5 12h14m-5.500-5.500L19 12l-5.500 5.500"/>',
    ];
    return '<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($paths[$name] ?? '') . '</svg>';
}

/** Profile picture, or coloured initials when none has been uploaded. */
function avatar(array $user, string $size = ''): string
{
    $name = $user['full_name'] ?? '?';
    if (!empty($user['avatar'])) {
        return '<img class="avatar ' . e($size) . '" src="uploads/' . e($user['avatar']) . '" alt="' . e($name) . '">';
    }
    $words = preg_split('/\s+/', trim($name));
    $initials = mb_strtoupper(mb_substr($words[0], 0, 1) . (count($words) > 1 ? mb_substr(end($words), 0, 1) : ''));
    $tone = crc32($name) % 5;
    return '<span class="avatar tone-' . $tone . ' ' . e($size) . '" role="img" aria-label="' . e($name) . '">' . e($initials) . '</span>';
}

function badge(string $text, string $style = ''): string
{
    return '<span class="badge ' . e($style) . '">' . e($text) . '</span>';
}

function empty_state(string $title, string $hint = '', string $link = '', string $label = ''): string
{
    return '<div class="empty"><strong>' . e($title) . '</strong>' . ($hint ? '<p>' . e($hint) . '</p>' : '')
        . ($link ? '<a class="btn btn-secondary btn-sm" href="' . e($link) . '">' . e($label) . '</a>' : '') . '</div>';
}

function page_head(string $title, string $subtitle = '', string $actions = ''): void
{
    echo '<div class="page-head"><div><h1>' . e($title) . '</h1>' . ($subtitle ? '<p>' . e($subtitle) . '</p>' : '')
        . '</div>' . ($actions ? '<div class="actions">' . $actions . '</div>' : '') . '</div>';
}

/** <option> list for a <select>. */
function options(array $values, string $selected = ''): string
{
    $html = '';
    foreach ($values as $v) {
        $html .= '<option value="' . e($v) . '"' . ($v === $selected ? ' selected' : '') . '>' . e($v) . '</option>';
    }
    return $html;
}

function topic_checkboxes(array $selected): string
{
    $html = '<div class="chips">';
    foreach (TOPICS as $t) {
        $html .= '<label class="chip"><input type="checkbox" name="interests[]" value="' . e($t) . '"'
            . (in_array($t, $selected, true) ? ' checked' : '') . '><span>' . e($t) . '</span></label>';
    }
    return $html . '</div>';
}

/** A one-button form for actions such as register, delete or approve. */
function action_button(string $action, array $fields, string $label, string $class = 'btn', string $confirm = ''): string
{
    $html = '<form method="post" class="inline-form" data-soft' . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') . '>' . csrf_field()
        . '<input type="hidden" name="action" value="' . e($action) . '">';
    foreach ($fields as $k => $v) {
        $html .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    }
    return $html . '<button type="submit" class="' . e($class) . '">' . e($label) . '</button></form>';
}

/** Event summary card used on the home page, dashboard and events page. */
function event_card(array $ev): string
{
    $ts = strtotime($ev['starts_at']);
    $past = $ts < time();
    $left = max(0, $ev['capacity'] - ($ev['taken'] ?? 0));
    $status = !empty($ev['mine']) ? badge($past ? (!empty($ev['attended']) ? 'Attended' : 'Registered') : "You're going", 'green')
        : ($past ? badge('Ended') : ($left === 0 ? badge('Full', 'red') : badge("$left spots left", 'amber')));
    return '<a class="card event-card" href="event.php?id=' . (int) $ev['id'] . '" data-type="' . e($ev['type']) . '" data-search="' . e($ev['title'] . ' ' . $ev['topic'] . ' ' . $ev['location'] . ' ' . $ev['type']) . '">'
        . '<div class="date-tile"><span>' . date('M', $ts) . '</span><strong>' . date('j', $ts) . '</strong></div>'
        . '<div class="grow"><div class="meta">' . e($ev['type']) . ' · ' . e($ev['topic']) . '</div><h3>' . e($ev['title']) . '</h3>'
        . '<div class="meta">' . icon('clock') . date('D, g:i A', $ts) . ' ' . icon('pin') . e($ev['location']) . '</div>' . $status . '</div></a>';
}

/** SQL that returns events with seat counts and the viewer's registration. First parameter: user id. */
function events_sql(): string
{
    return 'SELECT e.*, (SELECT COUNT(*) FROM registrations r WHERE r.event_id = e.id) AS taken,
                   m.user_id IS NOT NULL AS mine, m.attended
            FROM events e LEFT JOIN registrations m ON m.event_id = e.id AND m.user_id = ?';
}

/** "www.example.com/page" becomes "example.com" for display. */
function host_of(string $url): string
{
    $host = (string) parse_url($url, PHP_URL_HOST);
    return preg_replace('/^www\\./i', '', $host) ?: $url;
}

function resource_card(array $r): string
{
    $external = !empty($r['external']);
    $state = !isset($r['completed']) ? '' : ($r['completed'] ? badge('Completed', 'green') : badge('In progress', 'amber'));
    return '<a class="card resource-card' . ($external ? ' is-external' : '') . '" href="resource.php?id=' . (int) $r['id'] . '"'
        . ' data-topic="' . e($r['topic']) . '" data-level="' . e($r['level']) . '" data-kind="' . ($external ? 'external' : 'site') . '"'
        . ' data-search="' . e($r['title'] . ' ' . $r['topic'] . ' ' . $r['summary'] . ' ' . $r['type'] . ($external ? ' ' . host_of($r['url']) . ' website link' : '')) . '">'
        . '<div class="card-top">' . badge($r['topic'], 'blue') . $state . '</div>'
        . '<h3>' . e($r['title']) . '</h3><p>' . e($r['summary']) . '</p>'
        . '<div class="meta">' . e($r['type']) . ' · ' . e($r['level']) . ' · ' . (int) $r['minutes'] . ' min</div>'
        . ($external ? '<div class="source">' . icon('external') . '<span>Opens ' . e(host_of($r['url'])) . '</span></div>' : '') . '</a>';
}
