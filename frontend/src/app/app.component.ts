import { CommonModule } from '@angular/common';
import { Component, OnInit, signal } from '@angular/core';
import { FormBuilder, FormGroup, ReactiveFormsModule, Validators } from '@angular/forms';
import { finalize } from 'rxjs/operators';
import { FishBatch, FishBatchPayload, FishBatchStatus } from './models/fish-batch.model';
import { FishBatchService } from './services/fish-batch.service';

type AlertType = 'success' | 'danger';

@Component({
  selector: 'app-root',
  standalone: true,
  imports: [CommonModule, ReactiveFormsModule],
  templateUrl: './app.component.html',
  styleUrl: './app.component.scss'
})
export class AppComponent implements OnInit {
  readonly statuses: FishBatchStatus[] = ['pending', 'drying', 'completed', 'halted'];
  readonly title = 'Automated Fish Drying - Batch Manager';

  batches = signal<FishBatch[]>([]);
  isLoading = signal(false);
  isSubmitting = signal(false);
  alertMessage = signal<string | null>(null);
  alertType = signal<AlertType>('success');
  editingBatch = signal<FishBatch | null>(null);

  readonly form: FormGroup;

  constructor(
    private readonly formBuilder: FormBuilder,
    private readonly fishBatchService: FishBatchService
  ) {
    this.form = this.formBuilder.group({
      batch_code: ['', [Validators.required, Validators.maxLength(50)]],
      species: ['', [Validators.required, Validators.maxLength(120)]],
      weight_kg: [null, [Validators.required, Validators.min(0)]],
      start_time: [null],
      target_moisture: [null, [Validators.min(0), Validators.max(100)]],
      current_moisture: [null, [Validators.min(0), Validators.max(100)]],
      status: ['pending', [Validators.required]],
      notes: ['']
    });
  }

  ngOnInit(): void {
    this.loadBatches();
  }

  get formTitle(): string {
    return this.editingBatch() ? 'Update Batch' : 'Log New Batch';
  }

  loadBatches(): void {
    this.isLoading.set(true);
    this.fishBatchService
      .getBatches()
      .pipe(finalize(() => this.isLoading.set(false)))
      .subscribe({
        next: (batches) => {
          this.batches.set(batches);
        },
        error: () => this.setAlert('Unable to load fish batches. Please try again.', 'danger')
      });
  }

  onSubmit(): void {
    if (this.form.invalid) {
      this.form.markAllAsTouched();
      return;
    }

    const payload = this.buildPayload();
    const currentBatch = this.editingBatch();

    this.isSubmitting.set(true);

    const request$ = currentBatch
      ? this.fishBatchService.updateBatch(currentBatch.id, payload)
      : this.fishBatchService.createBatch(payload);

    request$
      .pipe(finalize(() => this.isSubmitting.set(false)))
      .subscribe({
        next: (batch) => {
          if (currentBatch) {
            this.batches.update((items) =>
              items.map((item) => (item.id === batch.id ? batch : item))
            );
            this.setAlert(`Batch ${batch.batch_code} updated successfully.`, 'success');
          } else {
            this.batches.update((items) => [batch, ...items]);
            this.setAlert(`Batch ${batch.batch_code} created successfully.`, 'success');
          }

          this.resetForm();
        },
        error: () => this.setAlert('Saving the batch failed. Please retry.', 'danger')
      });
  }

  onEdit(batch: FishBatch): void {
    this.editingBatch.set(batch);
    this.form.patchValue({
      batch_code: batch.batch_code,
      species: batch.species,
      weight_kg: batch.weight_kg,
      start_time: batch.start_time ? this.toInputDate(batch.start_time) : null,
      target_moisture: batch.target_moisture,
      current_moisture: batch.current_moisture,
      status: batch.status,
      notes: batch.notes
    });
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  onDelete(batch: FishBatch): void {
    const confirmed = window.confirm(
      `Are you sure you want to remove batch ${batch.batch_code}?`
    );

    if (!confirmed) {
      return;
    }

    this.fishBatchService.deleteBatch(batch.id).subscribe({
      next: () => {
        this.batches.update((items) => items.filter((item) => item.id !== batch.id));
        this.setAlert(`Batch ${batch.batch_code} deleted.`, 'success');
        if (this.editingBatch()?.id === batch.id) {
          this.resetForm();
        }
      },
      error: () => this.setAlert('Could not delete the batch. Please try again.', 'danger')
    });
  }

  cancelEdit(): void {
    this.resetForm();
  }

  trackById(_: number, item: FishBatch): number {
    return item.id;
  }

  private buildPayload(): FishBatchPayload {
    const raw = this.form.value;

    const transformNumber = (value: unknown): number | null => {
      if (value === null || value === undefined || value === '') {
        return null;
      }

      const parsed = Number(value);
      return Number.isFinite(parsed) ? parsed : null;
    };

    return {
      batch_code: String(raw.batch_code).trim(),
      species: String(raw.species).trim(),
      weight_kg: Number(raw.weight_kg),
      start_time: raw.start_time ? new Date(raw.start_time).toISOString() : null,
      target_moisture: transformNumber(raw.target_moisture),
      current_moisture: transformNumber(raw.current_moisture),
      status: (raw.status as FishBatchStatus) ?? 'pending',
      notes: raw.notes ? String(raw.notes).trim() : null
    };
  }

  private resetForm(): void {
    this.form.reset({
      status: 'pending'
    });
    this.editingBatch.set(null);
  }

  private toInputDate(value: string): string {
    const date = new Date(value);
    const iso = date.toISOString();
    return iso.slice(0, 16);
  }

  private setAlert(message: string, type: AlertType): void {
    this.alertMessage.set(message);
    this.alertType.set(type);
    globalThis.setTimeout(() => this.alertMessage.set(null), 4000);
  }
}
