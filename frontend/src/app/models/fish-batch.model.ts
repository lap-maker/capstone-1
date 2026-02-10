export type FishBatchStatus = 'pending' | 'drying' | 'completed' | 'halted';

export interface FishBatch {
  id: number;
  batch_code: string;
  species: string;
  weight_kg: number;
  start_time: string | null;
  target_moisture: number | null;
  current_moisture: number | null;
  status: FishBatchStatus;
  notes: string | null;
  created_at: string;
  updated_at: string;
}

export interface FishBatchPayload {
  batch_code: string;
  species: string;
  weight_kg: number;
  start_time: string | null;
  target_moisture: number | null;
  current_moisture: number | null;
  status: FishBatchStatus;
  notes: string | null;
}
