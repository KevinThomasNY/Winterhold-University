<?php
// The building blocks of a page: tables, forms, buttons, links and pop-ups.
//
// Plain values are always escaped. A function that returns markup returns an
// Html object, and only those are printed as they are:
//
//   data_table([
//       'Course Name' => 'course_name',                                   a column of the row
//       'Name' => full_name(...),                                         a function of the row
//       'Info' => fn ($row) => link_to('Info', 'x.php', ['id' => 1]),     markup
//   ], $rows);

final readonly class Html
{
    public function __construct(private string $markup)
    {
    }

    public function __toString(): string
    {
        return $this->markup;
    }
}

/** Text is escaped, markup is not. */
function show(mixed $content): string
{
    return $content instanceof Html ? (string) $content : e($content);
}

/** ['min' => 1, 'required' => true] -> ' min="1" required'. False and null are left out. */
function attributes(array $attributes): string
{
    $html = '';
    foreach ($attributes as $name => $value) {
        $html .= match ($value) {
            false, null => '',
            true => " $name",
            default => " $name=\"" . e($value) . '"',
        };
    }
    return $html;
}

function icon(string $name, string $class = 'inline h-5 w-5 text-white'): Html
{
    return new Html('<svg class="' . $class . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ICONS[$name] . '</svg>');
}

function heading(string $text): void
{
    echo '<h2 class="mx-8 mb-1 inline-block bg-blue-100 text-blue-800 text-lg font-medium px-2.5 py-0.5 rounded">' . e($text) . '</h2>';
}

// ------------------------------------------------------------------ tables

/** Columns as 'Heading' => name of the column, or a function of the row. */
function data_table(array $columns, iterable $rows): void
{
    $cell = 'py-4 px-6 text-sm font-medium text-gray-900 whitespace-nowrap';
    ?>
        <div class="mx-8 mb-8 overflow-x-auto shadow-md sm:rounded-lg">
            <table class="min-w-full">
                <?php table_content($columns, $rows, 'bg-white border-b hover:bg-gray-50', $cell, 'bg-gray-50 py-3 px-6 text-xs font-medium tracking-wider text-left text-gray-700 uppercase') ?>
            </table>
        </div>
    <?php
}

/** A table to search and sort in the browser. The page needs the 'tables' feature. */
function sortable_table(array $columns, iterable $rows): void
{
    ?>
        <div class="mx-8 my-4 flex flex-col">
            <table class="sortable-table">
                <?php table_content($columns, $rows, 'hover:bg-gray-50') ?>
            </table>
        </div>
    <?php
}

function table_content(array $columns, iterable $rows, string $rowClass, ?string $cellClass = null, ?string $headClass = null): void
{
    $class = fn (?string $class): string => attributes(['class' => $class]);
    echo '<thead><tr>';
    foreach (array_keys($columns) as $heading) {
        echo '<th scope="col"' . $class($headClass) . '>' . e($heading) . '</th>';
    }
    echo '</tr></thead><tbody>';
    foreach ($rows as $row) {
        echo '<tr' . $class($rowClass) . '>';
        foreach ($columns as $value) {
            echo '<td' . $class($cellClass) . '>' . show($value instanceof Closure ? $value($row) : $row[$value]) . '</td>';
        }
        echo '</tr>';
    }
    echo '</tbody>';
}

// Columns that several tables share
const STUDENT_COLUMNS = ['Student ID' => 'student_id', 'First Name' => 'first_name', 'Last Name' => 'last_name'];
const ADDRESS_COLUMNS = ['DOB' => 'date_of_birth', 'Address' => 'address', 'City' => 'city', 'State' => 'state', 'Zip Code' => 'zip'];
const TRANSCRIPT_COLUMNS = ['CRN' => 'crn', 'Course Name' => 'course_name', 'Course #' => 'course_id', 'Grade' => 'grade', 'Credits' => 'course_credits'];
const PREREQUISITE_COLUMNS = [
    'Course id' => 'course_id',
    'Course Name' => 'course_name',
    'Course Credits' => 'course_credits',
    'Department' => 'department_name',
    'Minimum Grade' => 'minimum_grade',
];

/** The columns every class schedule starts with. */
function class_columns(): array
{
    return [
        'CRN' => 'crn',
        'Course Name' => 'course_name',
        'Course #' => 'course_id',
        'Department' => 'department_name',
        'Section' => 'section',
        'Professor' => full_name(...),
        'Building' => 'building_name',
        'Room #' => 'room_number',
        'DAY' => 'day_id',
        'Start Time' => 'period_start',
        'End Time' => 'period_end',
    ];
}

/** A white box with "Label: value" lines. */
function info_card(string $title, array $lines): void
{
    echo '<div class="m-8 bg-white shadow-md sm:rounded-lg"><h1 class="px-5 py-3 text-xl text-black">' . e($title) . '</h1>';
    foreach ($lines as $label => $value) {
        echo '<p class="px-5 py-1 text-base text-gray-600">' . e(is_int($label) ? $value : "$label: $value") . '</p>';
    }
    echo '</div>';
}

/** What the transcript and the degree audit both say about a student. */
function student_summary(array $student, array $record): array
{
    return [
        'Student Name' => full_name($student),
        'Student ID' => $student['student_id'],
        'Major' => $student['major_name'],
        'Department' => $student['department_name'],
        'GPA' => number_format($record['gpa'], 2, '.', ''),
    ];
}

function minor_summary(array $student): array
{
    return $student['minor_id'] === null ? ['No Minor'] : ['Minor' => $student['minor_name']];
}

/** Calls one of the functions in charts.js. */
function draw_chart(string $id, string $function, string $class, array $arguments): void
{
    echo '<div class="' . $class . '"><canvas id="' . $id . '"></canvas></div><script>'
        . $function . '(' . implode(', ', array_map(js(...), [$id, ...$arguments])) . ');</script>';
}

// ------------------------------------------------------- links and buttons

/** Styles: link, link-green, link-red, or btn with btn-primary, btn-danger or btn-neutral. */
function link_to(string $label, string $page, array $query = [], string $style = 'link', ?string $icon = null): Html
{
    $address = $page . ($query ? '?' . http_build_query($query) : '');
    return new Html('<a href="' . e($address) . '" class="' . $style . '">' . e($label) . ($icon ? ' ' . icon($icon) : '') . '</a>');
}

/** A button that sends its values to another page. Everything that changes data uses one. */
function post_button(string $label, string $action, array $values = [], string $style = 'link', ?string $icon = null): Html
{
    return new Html('<form method="post" action="' . e($action) . '" class="inline">' . csrf_field() . hidden_fields($values)
        . '<button type="submit" class="' . $style . '">' . e($label) . ($icon ? ' ' . icon($icon) : '') . '</button></form>');
}

function hidden_fields(array $values): Html
{
    $html = '';
    foreach ($values as $name => $value) {
        $html .= '<input type="hidden" name="' . e($name) . '" value="' . e($value) . '">';
    }
    return new Html($html);
}

// ------------------------------------------------------------------- forms

/** Opens a form. Without an action it is sent to the page it is on. */
function form_start(array $hidden = [], ?string $action = null): void
{
    echo '<form method="post" action="' . e($action ?? $_SERVER['SCRIPT_NAME']) . '" class="m-8">' . csrf_field() . hidden_fields($hidden);
}

function form_end(string $button = 'Submit'): void
{
    echo submit_button($button) . '</form>';
}

function submit_button(string $label): Html
{
    return new Html('<button type="submit" class="submit-button block mt-5">' . e($label) . '</button>');
}

function field_label(string $label, string $id): void
{
    echo '<label class="block mt-3 text-base text-white" for="' . e($id) . '">' . e($label) . '</label>';
}

/** A drop-down. Options as value => label. With a placeholder, something has to be chosen. */
function select_field(string $name, ?string $label, array $options, mixed $selected = null, ?string $placeholder = null, array $attributes = []): void
{
    if ($label !== null) {
        field_label($label, $name);
    }
    echo '<select' . attributes($attributes + ['id' => $name, 'name' => $name, 'required' => $placeholder !== null])
        . ' class="h-10 px-3 text-base text-gray-700 bg-white border rounded-lg max-w-full">';
    if ($placeholder !== null) {
        echo '<option value="" disabled selected>' . e($placeholder) . '</option>';
    }
    foreach ($options as $value => $text) {
        echo '<option' . attributes(['value' => (string) $value, 'selected' => $selected !== null && (string) $value === (string) $selected]) . '>' . e($text) . '</option>';
    }
    echo '</select>';
}

/** For select_field(): options whose value is also the label. */
function same_labels(array $values): array
{
    return array_combine($values, $values);
}

/** A drop-down for one table cell and its submit button for another. */
function select_form(string $name, array $options, array $hidden): array
{
    ob_start();
    echo '<form id="' . e($name) . '-form" method="post" action="' . e($_SERVER['SCRIPT_NAME']) . '">' . csrf_field() . hidden_fields($hidden);
    select_field($name, null, $options, null, '-- select an option --');
    echo '</form>';
    return [new Html(ob_get_clean()), new Html('<button type="submit" form="' . e($name) . '-form" class="submit-button">Submit</button>')];
}

function input_field(string $name, string $label, array $attributes = []): void
{
    field_label($label, $name);
    echo '<input' . attributes($attributes + ['type' => 'text', 'id' => $name, 'name' => $name, 'required' => true])
        . ' class="block p-2.5 text-sm text-gray-900 bg-gray-50 border border-gray-300 rounded-lg">';
}

/** The department drop-down of the filter forms. */
function department_field(PDO $db): void
{
    select_field('department_name', 'Select Department:', same_labels([ALL_DEPARTMENTS, ...department_names($db)]), input('department_name'));
}

/** The department chosen in department_field(), or null for all of them. */
function chosen_department(): ?string
{
    return in_array(input('department_name'), ['', ALL_DEPARTMENTS], true) ? null : input('department_name');
}

/** A form with only the department drop-down. */
function department_filter(PDO $db): void
{
    form_start();
    department_field($db);
    form_end();
}

/** All personal details, filled in from $user when given. */
function user_fields(array $user = []): void
{
    foreach (USER_FIELDS as $group) {
        echo '<div class="grid xl:grid-cols-2 xl:gap-6">';
        foreach ($group as $name => $field) {
            $label = array_shift($field);
            line_field($name, $label, $field + ['value' => $user[$name] ?? null]);
        }
        echo '</div>';
    }
}

/** A text field drawn as a line, with its label floating above it. */
function line_field(string $name, string $label, array $attributes = []): void
{
    echo '<div class="relative z-0 mb-6 w-full group"><input'
        . attributes($attributes + ['type' => 'text', 'id' => $name, 'name' => $name, 'placeholder' => ' ', 'required' => true])
        . ' class="block py-2.5 px-0 w-full text-sm text-white bg-transparent border-0 border-b-2 appearance-none focus:outline-none focus:ring-0 focus:border-red-600 peer">'
        . '<label for="' . e($name) . '" class="absolute text-sm text-green-400 duration-300 transform -translate-y-6 scale-75 top-3 -z-10 origin-[0] peer-focus:text-red-600 peer-placeholder-shown:scale-100 peer-placeholder-shown:translate-y-0 peer-focus:scale-75 peer-focus:-translate-y-6">'
        . e($label) . '</label></div>';
}

// -------------------------------------------------------- search and pages

/** Reads the filters of a list from the address. $choices is name => [label, allowed values]; the first value is the default. */
function list_filters(array $choices): array
{
    $filters = ['q' => is_string($_GET['q'] ?? null) ? trim($_GET['q']) : ''];
    foreach ($choices as $name => [, $values]) {
        $filters[$name] = in_array($_GET[$name] ?? null, $values, true) ? $_GET[$name] : $values[0];
    }
    return $filters;
}

/** The search form of a list, the list itself and the links to its other pages. */
function people_table(array $list, array $columns, array $filters, array $choices): void
{
    echo '<form class="m-8 flex flex-wrap items-end gap-4" method="get"><div>';
    input_field('q', 'Name or ID', ['type' => 'search', 'value' => $filters['q'], 'required' => false]);
    echo '</div>';
    foreach ($choices as $name => [$label, $values]) {
        echo '<div>';
        select_field($name, $label, same_labels($values), $filters[$name]);
        echo '</div>';
    }
    echo submit_button('Show') . '</form>';

    page_links($list['total'], $list['page'], $filters);
    data_table($columns, $list['rows']);
    page_links($list['total'], $list['page'], $filters);
}

/** "Showing 1-50 of 900" with links to the previous and next page of a list. */
function page_links(int $total, int $page, array $filters): void
{
    $last = $page * PAGE_SIZE;
    echo '<p class="mx-8 my-4 text-white">' . ($total ? 'Showing ' . ($last - PAGE_SIZE + 1) . '-' . min($total, $last) . " of $total" : 'Nobody found');
    foreach (['Previous' => $page > 1 ? $page - 1 : null, 'Next' => $last < $total ? $page + 1 : null] as $label => $to) {
        echo $to ? ' ' . link_to($label, '', $filters + ['page' => $to], 'underline mx-2') : '';
    }
    echo '</p>';
}

/** The page number in the address. */
function page_number(): int
{
    return max(1, (int) ($_GET['page'] ?? 1));
}

// ----------------------------------------------------------------- pop-ups

/** Shows a SweetAlert2 pop-up, then opens the next page if there is one. The page needs the 'alerts' feature. */
function popup(array $options, ?string $next = null): void
{
    echo '<script>Swal.fire(' . js($options) . ')' . ($next === null ? '' : '.then(() => { window.location = ' . js($next) . '; })') . ';</script>';
}

/** Explains why a table is empty. */
function empty_popup(array $rows, string $title, string $text, ?string $next = null, string $button = 'Ok'): void
{
    if (!$rows) {
        popup(['title' => $title, 'text' => $text, 'icon' => 'info', 'confirmButtonText' => $button], $next);
    }
}

/** What happened to a form that stays on its own page: null when it was not sent yet. */
function form_result(?array $problems, string $success, string $failure): void
{
    if ($problems === null) {
        return;
    }
    foreach ($problems as $problem) {
        echo '<h2 class="mx-8 mt-5 text-white">' . e($problem) . '</h2>';
    }
    echo '<h2 class="mx-8 mt-5 ' . ($problems ? 'text-red-500' : 'text-green-500') . '">' . e($problems ? $failure : $success) . '</h2>';
}
