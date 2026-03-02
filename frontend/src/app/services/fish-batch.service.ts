import { inject, Injectable } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable, map } from 'rxjs';
import { FishBatch, FishBatchPayload } from '../models/fish-batch.model';
import { environment } from '../../environments/environment';

interface ApiResponse<T> {
  data: T;
}

@Injectable({
  providedIn: 'root'
})
export class FishBatchService {
  private readonly http = inject(HttpClient);
  private readonly baseUrl = `${environment.apiUrl}/batches`;

  getBatches(): Observable<FishBatch[]> {
    return this.http
      .get<ApiResponse<FishBatch[]>>(this.baseUrl)
      .pipe(map((response) => response.data));
  }

  createBatch(payload: FishBatchPayload): Observable<FishBatch> {
    return this.http
      .post<ApiResponse<FishBatch>>(this.baseUrl, payload)
      .pipe(map((response) => response.data));
  }

  updateBatch(id: number, payload: FishBatchPayload): Observable<FishBatch> {
    return this.http
      .put<ApiResponse<FishBatch>>(`${this.baseUrl}/${id}`, payload)
      .pipe(map((response) => response.data));
  }

  deleteBatch(id: number): Observable<void> {
    return this.http.delete<void>(`${this.baseUrl}/${id}`);
  }
}
