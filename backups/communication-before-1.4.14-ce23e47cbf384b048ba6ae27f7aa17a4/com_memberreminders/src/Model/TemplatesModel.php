<?php

namespace Oskaras\Component\Memberreminders\Administrator\Model;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Filter\OutputFilter;

class TemplatesModel extends BaseDatabaseModel
{
    public function getTemplates(): array
    {
        $db = $this->getDatabase();

        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__memberreminders_templates'))
            ->order([
                $db->quoteName('is_system') . ' DESC',
                $db->quoteName('title') . ' ASC',
            ]);

        $db->setQuery($query);

        return $db->loadObjectList() ?: [];
    }

    public function getTemplate(int $id): ?object
    {
        if ($id <= 0) {
            return null;
        }

        $db = $this->getDatabase();

        $query = $db->getQuery(true)
            ->select('*')
            ->from($db->quoteName('#__memberreminders_templates'))
            ->where($db->quoteName('id') . ' = ' . (int) $id);

        $db->setQuery($query);

        return $db->loadObject();
    }

    public function saveTemplate(array $data): void
    {
        $db = $this->getDatabase();

        /*
         * Palaikomi abu laukų pavadinimų variantai:
         *
         * id / template_id
         * title / template_title
         * alias / template_alias
         */
        $id = (int) ($data['template_id'] ?? $data['id'] ?? 0);

        $title = trim((string) (
            $data['template_title']
            ?? $data['title']
            ?? ''
        ));

        $subject = trim((string) ($data['subject'] ?? ''));

        /*
         * Kūnas turi būti gaunamas RAW formatu.
         * Čia nenaudojamas strip_tags, htmlspecialchars ar InputFilter.
         */
        $body = (string) ($data['body'] ?? '');

        /*
         * Jei redaktorius grąžino paprastą tekstą, išsaugome jo
         * pastraipas kaip HTML. Jei HTML jau yra – jo neliečiame.
         */
        $body = $this->normaliseBody($body);

        /*
         * Jei published laukas formoje nepateiktas, naujas šablonas
         * pagal nutylėjimą publikuojamas.
         */
        $published = array_key_exists('published', $data)
            ? (!empty($data['published']) ? 1 : 0)
            : 1;

        if ($title === '') {
            $title = 'Custom template';
        }

        $submittedAlias = trim((string) (
            $data['template_alias']
            ?? $data['alias']
            ?? ''
        ));

        $alias = $submittedAlias !== ''
            ? OutputFilter::stringURLSafe($submittedAlias)
            : OutputFilter::stringURLSafe($title);

        if ($alias === '') {
            $alias = 'custom-template';
        }

        $now = Factory::getDate()->toSql();

        if ($id > 0) {
            $query = $db->getQuery(true)
                ->update($db->quoteName('#__memberreminders_templates'))
                ->set(
                    $db->quoteName('title')
                    . ' = '
                    . $db->quote($title)
                )
                ->set(
                    $db->quoteName('alias')
                    . ' = '
                    . $db->quote($alias)
                )
                ->set(
                    $db->quoteName('subject')
                    . ' = '
                    . $db->quote($subject)
                )
                ->set(
                    $db->quoteName('body')
                    . ' = '
                    . $db->quote($body)
                )
                ->set(
                    $db->quoteName('published')
                    . ' = '
                    . (int) $published
                )
                ->set(
                    $db->quoteName('modified')
                    . ' = '
                    . $db->quote($now)
                )
                ->where(
                    $db->quoteName('id')
                    . ' = '
                    . (int) $id
                );

            /*
             * Nededame:
             *
             * ->where(is_system = 0)
             *
             * nes dabartinė komponento sąsaja leidžia redaguoti ir
             * sisteminių šablonų temą bei turinį.
             */
            $db->setQuery($query)->execute();

            return;
        }

        $alias = $this->makeUniqueAlias($alias);

        $columns = [
            'title',
            'alias',
            'subject',
            'body',
            'is_system',
            'published',
            'created',
            'modified',
        ];

        $values = [
            $db->quote($title),
            $db->quote($alias),
            $db->quote($subject),
            $db->quote($body),
            0,
            (int) $published,
            $db->quote($now),
            $db->quote($now),
        ];

        $query = $db->getQuery(true)
            ->insert($db->quoteName('#__memberreminders_templates'))
            ->columns($db->quoteName($columns))
            ->values(implode(',', $values));

        $db->setQuery($query)->execute();
    }

    public function deleteTemplate(int $id): void
    {
        if ($id <= 0) {
            return;
        }

        $db = $this->getDatabase();

        $query = $db->getQuery(true)
            ->delete($db->quoteName('#__memberreminders_templates'))
            ->where($db->quoteName('id') . ' = ' . (int) $id)
            ->where($db->quoteName('is_system') . ' = 0');

        $db->setQuery($query)->execute();
    }

    /**
     * Išsaugo esamą HTML struktūrą.
     * Paprastą tekstą su eilučių lūžiais konvertuoja į HTML pastraipas.
     */
    private function normaliseBody(string $body): string
    {
        $body = trim($body);

        if ($body === '') {
            return '';
        }

        /*
         * Jei turinyje jau yra HTML blokų ar <br>, paliekame jį tokį,
         * kokį grąžino Joomla redaktorius.
         */
        if (
            preg_match(
                '/<(p|div|table|ul|ol|li|br|h[1-6]|blockquote|img|a|span)\b/i',
                $body
            )
        ) {
            return $body;
        }

        /*
         * Suvienodiname Windows, Linux ir senus Mac eilučių lūžius.
         */
        $body = str_replace(["\r\n", "\r"], "\n", $body);

        /*
         * Dvi ar daugiau tuščių eilučių laikomos nauja pastraipa.
         */
        $paragraphs = preg_split('/\n{2,}/', $body) ?: [];

        $html = [];

        foreach ($paragraphs as $paragraph) {
            $paragraph = trim($paragraph);

            if ($paragraph === '') {
                continue;
            }

            /*
             * Vienos pastraipos viduje likę eilučių lūžiai tampa <br>.
             */
            $paragraph = nl2br(
                htmlspecialchars(
                    $paragraph,
                    ENT_QUOTES | ENT_SUBSTITUTE,
                    'UTF-8'
                ),
                false
            );

            $html[] = '<p>' . $paragraph . '</p>';
        }

        return implode("\n", $html);
    }

    /**
     * Sugeneruoja unikalų alias naujam šablonui.
     */
    private function makeUniqueAlias(string $alias): string
    {
        $db = $this->getDatabase();

        $baseAlias = $alias;
        $counter = 2;

        while (true) {
            $query = $db->getQuery(true)
                ->select('COUNT(*)')
                ->from($db->quoteName('#__memberreminders_templates'))
                ->where(
                    $db->quoteName('alias')
                    . ' = '
                    . $db->quote($alias)
                );

            $db->setQuery($query);

            if ((int) $db->loadResult() === 0) {
                return $alias;
            }

            $alias = $baseAlias . '-' . $counter;
            $counter++;
        }
    }
}