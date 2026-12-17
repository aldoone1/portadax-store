<?php

namespace Drupal\portadax_store\Form;

use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Render\Markup;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class YapeConfigForm extends FormBase {

  public function getFormId(): string {
    return 'portadax_store_yape_config_form';
  }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $st = \Drupal::state();
    $numero = (string) $st->get('portadax_store.yape_numero', '');
    $titular = (string) $st->get('portadax_store.yape_titular', 'portaDAX');
    $qrUrl = (string) $st->get('portadax_store.yape_qr_url', '');

    $form['#attributes']['enctype'] = 'multipart/form-data';

    $form['nav'] = [
      '#markup' => Markup::create(
        '<div style="margin-bottom:16px;display:flex;gap:10px;flex-wrap:wrap;">'
        . '<a href="/admin/portadax/pedidos" style="display:inline-block;padding:8px 14px;border-radius:8px;background:#0f172a;color:#fff;text-decoration:none;font-weight:600;">← Volver a Pedidos</a>'
        . '<a href="/tienda/checkout" target="_blank" style="display:inline-block;padding:8px 14px;border-radius:8px;border:1px solid #cbd5e1;color:#0f172a;text-decoration:none;font-weight:600;">Ver checkout</a>'
        . '</div>'
      ),
    ];

    $form['yape_numero'] = [
      '#type' => 'textfield',
      '#title' => 'Número de Yape',
      '#default_value' => $numero,
      '#required' => TRUE,
      '#maxlength' => 20,
      '#attributes' => ['placeholder' => 'Ej. 987654321'],
      '#description' => 'Número de celular afiliado a Yape donde recibirás los pagos.',
    ];

    $form['yape_titular'] = [
      '#type' => 'textfield',
      '#title' => 'Nombre del titular',
      '#default_value' => $titular,
      '#required' => TRUE,
      '#maxlength' => 120,
      '#attributes' => ['placeholder' => 'Ej. Juan Pérez / portaDAX'],
      '#description' => 'Nombre que verá el cliente al realizar el pago.',
    ];

    $form['yape_qr'] = [
      '#type' => 'file',
      '#title' => 'Imagen del QR de Yape (PNG, JPG o WebP)',
      '#attributes' => ['accept' => 'image/png,image/jpeg,image/webp'],
      '#description' => 'Sube una imagen clara de tu código QR. Si no seleccionas archivo, se conserva el QR actual.',
    ];

    if ($qrUrl !== '') {
      $qrEsc = htmlspecialchars($qrUrl, ENT_QUOTES, 'UTF-8');
      $form['qr_preview'] = [
        '#markup' => Markup::create(
          '<div style="margin:12px 0;padding:14px;border:1px solid #d8b4fe;background:#faf5ff;border-radius:10px;display:inline-block;max-width:100%;box-sizing:border-box;">'
          . '<div style="font-weight:700;color:#581c87;margin-bottom:8px;">QR actual visible para tus clientes:</div>'
          . '<img src="' . $qrEsc . '" alt="QR Yape actual" style="max-width:220px;width:100%;height:auto;border-radius:8px;box-sizing:border-box;border:1px solid #e2e8f0;background:#fff;padding:6px;display:block;">'
          . '</div>'
        ),
      ];
      $form['eliminar_qr'] = [
        '#type' => 'checkbox',
        '#title' => 'Eliminar el QR actual',
      ];
    }

    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = [
      '#type' => 'submit',
      '#value' => 'Guardar configuración de Yape',
      '#button_type' => 'primary',
    ];

    $form['#attached']['library'][] = 'portadax_store/admin';
    return $form;
  }

  public function validateForm(array &$form, FormStateInterface $form_state): void {
    $numero = trim((string) $form_state->getValue('yape_numero', ''));
    if (!preg_match('/^[0-9+\s-]{6,20}$/', $numero)) {
      $form_state->setErrorByName('yape_numero', 'Ingresa un número válido (solo dígitos, espacios o +).');
    }

    $allFiles = \Drupal::request()->files->get('files');
    $uploaded = is_array($allFiles) ? ($allFiles['yape_qr'] ?? NULL) : NULL;
    if ($uploaded instanceof UploadedFile && $uploaded->getError() !== UPLOAD_ERR_NO_FILE) {
      if (!$uploaded->isValid()) {
        $form_state->setErrorByName('yape_qr', 'Error al subir la imagen del QR (revisa el peso del archivo).');
        return;
      }
      if ($uploaded->getSize() > 5 * 1024 * 1024) {
        $form_state->setErrorByName('yape_qr', 'La imagen supera el máximo permitido de 5 MB.');
        return;
      }
      $imgInfo = @getimagesize($uploaded->getPathname());
      $tiposOk = [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP];
      if (!is_array($imgInfo) || !in_array($imgInfo[2] ?? 0, $tiposOk, TRUE)) {
        $form_state->setErrorByName('yape_qr', 'El archivo debe ser una imagen válida PNG, JPG o WebP.');
      }
    }
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $st = \Drupal::state();
    $st->set('portadax_store.yape_numero', trim((string) $form_state->getValue('yape_numero', '')));
    $st->set('portadax_store.yape_titular', trim((string) $form_state->getValue('yape_titular', '')));

    $dir = \Drupal::root() . '/sites/default/files/portadax_yape';

    if ((bool) $form_state->getValue('eliminar_qr', FALSE)) {
      $actual = (string) $st->get('portadax_store.yape_qr_url', '');
      $base = basename($actual);
      if ($base !== '' && preg_match('/^yape_qr_\d+\.(png|jpg|webp)$/', $base) && is_file($dir . '/' . $base)) {
        @unlink($dir . '/' . $base);
      }
      $st->set('portadax_store.yape_qr_url', '');
    }

    $allFiles = \Drupal::request()->files->get('files');
    $uploaded = is_array($allFiles) ? ($allFiles['yape_qr'] ?? NULL) : NULL;
    if ($uploaded instanceof UploadedFile && $uploaded->getError() !== UPLOAD_ERR_NO_FILE && $uploaded->isValid()) {
      $imgInfo = @getimagesize($uploaded->getPathname());
      $extMap = [
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_WEBP => 'webp',
      ];
      $ext = $extMap[$imgInfo[2] ?? 0] ?? 'png';

      if (!is_dir($dir) && !@mkdir($dir, 0775, TRUE) && !is_dir($dir)) {
        $this->messenger()->addError('No se pudo crear la carpeta para guardar el QR.');
        return;
      }

      $anterior = (string) $st->get('portadax_store.yape_qr_url', '');
      $baseAnt = basename($anterior);
      if ($baseAnt !== '' && preg_match('/^yape_qr_\d+\.(png|jpg|webp)$/', $baseAnt) && is_file($dir . '/' . $baseAnt)) {
        @unlink($dir . '/' . $baseAnt);
      }

      $filename = 'yape_qr_' . time() . '.' . $ext;
      $uploaded->move($dir, $filename);
      @chmod($dir . '/' . $filename, 0644);
      $st->set('portadax_store.yape_qr_url', '/sites/default/files/portadax_yape/' . $filename);
    }

    foreach (['render', 'dynamic_page_cache', 'page'] as $b) {
      if (\Drupal::hasService('cache.' . $b)) {
        \Drupal::service('cache.' . $b)->deleteAll();
      }
    }

    $this->messenger()->addStatus('Configuración de Yape y QR guardada correctamente.');
  }

}
