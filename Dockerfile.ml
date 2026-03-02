FROM python:3.11-slim

WORKDIR /app

# Install system dependencies (minimal for headless OpenCV)
RUN apt-get update && apt-get install -y \
    libsm6 \
    libxext6 \
    libxrender-dev \
    libgomp1 \
    libopenblas-dev \
    && rm -rf /var/lib/apt/lists/*

# Copy requirements
COPY python_ml/requirements.txt .

# Install Python dependencies
RUN pip install --no-cache-dir -r requirements.txt && \
    pip install --no-cache-dir flask flask-cors

# Copy application files
COPY python_ml/ .

EXPOSE 5000

CMD ["python", "api.py"]
