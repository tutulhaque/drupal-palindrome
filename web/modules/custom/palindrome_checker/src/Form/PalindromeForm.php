<?php

namespace Drupal\palindrome_checker\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Palindrome check form.
 */
class PalindromeForm extends FormBase
{

    /**
     * {@inheritdoc}
     */
    public function getFormId()
    {
        return 'palindrome_checker_form';
    }

    /**
     * {@inheritdoc}
     */
    public function buildForm(array $form, FormStateInterface $form_state)
    {
        $form['text'] = [
            '#type' => 'textarea',
            '#title' => $this->t('Text to check'),
            '#description' => $this->t('Enter text (letters, numbers). Punctuation and spaces will be ignored.'),
            '#rows' => 3,
            '#required' => TRUE,
        ];

        // If there's a result stored in the form state from a previous submit,
        // show it.
        if ($form_state->has('palindrome_result')) {
            $result = $form_state->get('palindrome_result');
            $form['result'] = [
                '#type' => 'markup',
                '#markup' => '<div class="palindrome-result"><strong>' . $this->t('Result:') . '</strong> ' . $result . '</div>',
            ];
        }

        $form['actions'] = ['#type' => 'actions'];
        $form['actions']['submit'] = [
            '#type' => 'submit',
            '#value' => $this->t('Check'),
            '#button_type' => 'primary',
        ];

        return $form;
    }

    /**
     * {@inheritdoc}
     */
    public function validateForm(array &$form, FormStateInterface $form_state)
    {
        $value = $form_state->getValue('text');
        if (trim($value) === '') {
            $form_state->setErrorByName('text', $this->t('Please enter some text.'));
        }
    }

    /**
     * {@inheritdoc}
     */
    public function submitForm(array &$form, FormStateInterface $form_state)
    {
        $input = $form_state->getValue('text');

        // Normalize: remove anything that's not a letter/number, normalize case.
        // Use Unicode-aware classes (p{L}=letters, p{N}=numbers) and /u.
        $normalized = mb_strtolower(preg_replace('/[^\p{L}\p{N}]+/u', '', $input), 'UTF-8');

        // Reverse the normalized string in a Unicode-safe way.
        $reversed = $this->mb_strrev($normalized);

        if ($normalized === '') {
            $message = $this->t('Nothing to check after removing non-alphanumeric characters.');
        } elseif ($normalized === $reversed) {
            $message = $this->t('"%original" is a palindrome.', ['%original' => $input]);
        } else {
            $message = $this->t('"%original" is not a palindrome.', ['%original' => $input]);
        }

        // Show a messenger message and rebuild form with result.
        $this->messenger()->addMessage($message);
        $form_state->set('palindrome_result', $message);
        $form_state->setRebuild(TRUE);
    }

    /**
     * Unicode-safe string reverse.
     */
    private function mb_strrev(string $string): string
    {
        $length = mb_strlen($string, 'UTF-8');
        $reversed = '';
        for ($i = $length - 1; $i >= 0; $i--) {
            $reversed .= mb_substr($string, $i, 1, 'UTF-8');
        }
        return $reversed;
    }
}
