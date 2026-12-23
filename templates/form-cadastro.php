<?php
defined('ABSPATH') || exit;
/** @var array $defaults */
/** @var array $vinculos */
/** @var array $secretarias */
/** @var array $categorias */
?>
<div class="cm-wrap">
    <div class="cm-card">
        <div id="cm-feedback" class="cm-feedback" aria-live="polite"></div>

        <form id="cm-form" class="cm-form" enctype="multipart/form-data">
            <!-- 01 Identificação -->
            <div class="cm-section">
                <div class="cm-section-head">
                    <span class="cm-section-num">01</span>
                    <h3 class="cm-section-title">Identificação do cadastro</h3>
                </div>
                <div class="cm-grid cm-grid-3">
                    <div class="cm-field">
                        <label for="cm_data_cadastro">Data do cadastro <span class="cm-req">*</span></label>
                        <input type="text" id="cm_data_cadastro" name="data_cadastro_display" class="cm-input cm-input-readonly" value="<?php echo esc_attr($defaults['data_cadastro']); ?>" readonly>
                        <span class="cm-help">Preenchida automaticamente pelo sistema.</span>
                    </div>
                    <div class="cm-field">
                        <label for="cm_matricula">Matrícula <span class="cm-req">*</span></label>
                        <input type="text" id="cm_matricula" name="matricula" class="cm-input" value="<?php echo esc_attr($defaults['matricula']); ?>" placeholder="Digite a matrícula" required>
                    </div>
                    <div class="cm-field">
                        <label for="cm_nome_completo">Nome completo <span class="cm-req">*</span></label>
                        <input type="text" id="cm_nome_completo" name="nome_completo" class="cm-input" value="<?php echo esc_attr($defaults['nome_completo']); ?>" placeholder="Nome completo do motorista" required>
                    </div>
                </div>
            </div>

            <!-- 02 Dados funcionais -->
            <div class="cm-section">
                <div class="cm-section-head">
                    <span class="cm-section-num">02</span>
                    <h3 class="cm-section-title">Dados funcionais e de contato</h3>
                </div>
                <div class="cm-grid cm-grid-2">
                    <div class="cm-field">
                        <label for="cm_vinculo_funcional">Vínculo funcional <span class="cm-req">*</span></label>
                        <select id="cm_vinculo_funcional" name="vinculo_funcional" class="cm-input" required>
                            <option value="">Selecione...</option>
                            <?php foreach ($vinculos as $v) : ?>
                                <option value="<?php echo esc_attr($v); ?>"><?php echo esc_html($v); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cm-field">
                        <label for="cm_secretaria">Secretaria <span class="cm-req">*</span></label>
                        <select id="cm_secretaria" name="secretaria" class="cm-input" required>
                            <option value="">Selecione...</option>
                            <?php foreach ($secretarias as $s) : ?>
                                <option value="<?php echo esc_attr($s); ?>"><?php echo esc_html($s); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cm-field">
                        <label for="cm_cargo">Cargo ocupado <span class="cm-req">*</span></label>
                        <input type="text" id="cm_cargo" name="cargo" class="cm-input" placeholder="Digite o cargo" required>
                    </div>
                    <div class="cm-field">
                        <label for="cm_telefone">Telefone <span class="cm-req">*</span></label>
                        <input type="tel" id="cm_telefone" name="telefone" class="cm-input" placeholder="(00) 00000-0000" required>
                    </div>
                </div>
            </div>

            <!-- 03 CNH -->
            <div class="cm-section">
                <div class="cm-section-head">
                    <span class="cm-section-num">03</span>
                    <h3 class="cm-section-title">Informações da CNH</h3>
                </div>
                <div class="cm-grid cm-grid-3">
                    <div class="cm-field">
                        <label for="cm_numero_cnh">Número de registro da CNH <span class="cm-req">*</span></label>
                        <input type="text" id="cm_numero_cnh" name="numero_cnh" class="cm-input" placeholder="Número de registro" required>
                    </div>
                    <div class="cm-field">
                        <label for="cm_categoria_cnh">Categoria <span class="cm-req">*</span></label>
                        <select id="cm_categoria_cnh" name="categoria_cnh" class="cm-input" required>
                            <option value="">Selecione...</option>
                            <?php foreach ($categorias as $cat) : ?>
                                <option value="<?php echo esc_attr($cat); ?>"><?php echo esc_html($cat); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="cm-field">
                        <label for="cm_vencimento_cnh">Vencimento <span class="cm-req">*</span></label>
                        <input type="date" id="cm_vencimento_cnh" name="vencimento_cnh" class="cm-input" required>
                    </div>
                </div>
                <div class="cm-grid cm-grid-1 cm-mt">
                    <div class="cm-field">
                        <label for="cm_copia_cnh">Cópia digitalizada da CNH <span class="cm-req">*</span></label>
                        <label class="cm-dropzone cm-dropzone-center" for="cm_copia_cnh">
                            <span class="cm-dropzone-icon" aria-hidden="true">
                                <svg width="28" height="28" viewBox="0 0 24 24" fill="none"><path d="M12 16V4m0 0 4 4m-4-4-4 4" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><path d="M4 17v1a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-1" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                            </span>
                            <span class="cm-dropzone-text">
                                <strong>Clique para anexar</strong> ou arraste o arquivo
                                <span class="cm-dropzone-sub">PDF, JPG ou PNG (máx. 5MB)</span>
                            </span>
                            <span class="cm-dropzone-file" id="cm_copia_cnh_name">Nenhum arquivo selecionado</span>
                        </label>
                        <input type="file" id="cm_copia_cnh" name="copia_cnh" class="cm-file-input" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
                    </div>
                </div>
            </div>

            <!-- 04 Documentação complementar -->
            <div class="cm-section">
                <div class="cm-section-head">
                    <span class="cm-section-num">04</span>
                    <h3 class="cm-section-title">Documentação complementar</h3>
                </div>
                <div class="cm-grid cm-grid-3">
                    <?php
                    $anexos = array(
                        'anexo_1' => 'Anexo I',
                        'anexo_2' => 'Anexo II',
                        'anexo_3' => 'Anexo III',
                    );
                    foreach ($anexos as $key => $label) :
                    ?>
                    <div class="cm-field">
                        <label for="cm_<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?> <span class="cm-optional">Opcional</span></label>
                        <label class="cm-dropzone cm-dropzone-sm" for="cm_<?php echo esc_attr($key); ?>">
                            <span class="cm-dropzone-text">
                                <strong>Selecionar documento</strong>
                                <span class="cm-dropzone-sub">PDF, JPG ou PNG</span>
                            </span>
                            <span class="cm-dropzone-file" id="cm_<?php echo esc_attr($key); ?>_name">Nenhum arquivo selecionado</span>
                        </label>
                        <input type="file" id="cm_<?php echo esc_attr($key); ?>" name="<?php echo esc_attr($key); ?>" class="cm-file-input" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png">
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="cm-actions">
                <button type="reset" class="cm-btn cm-btn-secondary" id="cm-btn-cancelar">Cancelar</button>
                <button type="submit" class="cm-btn cm-btn-primary" id="cm-btn-salvar">
                    <span class="cm-btn-label">Salvar cadastro</span>
                </button>
            </div>
        </form>
    </div>
</div>
