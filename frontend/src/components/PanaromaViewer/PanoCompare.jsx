import React, { useEffect, useRef, useState } from "react";
import { ReactPhotoSphereViewer } from "react-photo-sphere-viewer";
import { EquirectangularAdapter } from "@photo-sphere-viewer/core";
import "./PanoCompare.css";

// Adapter riêng: giảm số phân đoạn để nhẹ GPU khi mở tối đa 4 màn hình cùng lúc
const COMPARE_ADAPTER = [EquirectangularAdapter, { resolution: 128 }];

// 3 dạng chia màn hình: 1 ô, 2 ô ngang, 4 ô (2x2)
const LAYOUT_SLOT_COUNT = { 1: 1, 2: 2, 4: 4 };
const MAX_SLOT_COUNT = 4;
const LAYOUTS = [1, 2, 4];

const radToDeg = (rad) => `${(rad * 180) / Math.PI}deg`;

// Chia option cho 4 slot, giữ option đang xem ở màn hình đầu tiên.
function buildInitialSlots(optionCount, initialIdx) {
  const slots = [];
  for (let slotIndex = 0; slotIndex < MAX_SLOT_COUNT; slotIndex++) {
    if (slotIndex === 0) slots.push(initialIdx);
    else slots.push((initialIdx + slotIndex) % optionCount);
  }
  return slots;
}

// Chuẩn hoá lựa chọn: mỗi slot giữ option hợp lệ của riêng nó,
// các slot được phép trùng option nhau.
function normalizeSlots(selections, optionCount) {
  if (optionCount <= 0) return [0, 0, 0, 0];
  const result = [];
  for (let slotIndex = 0; slotIndex < MAX_SLOT_COUNT; slotIndex++) {
    const value = selections[slotIndex];
    const isValid = typeof value === "number" && value >= 0 && value < optionCount;
    result.push(isValid ? value : 0);
  }
  return result;
}

const DEFAULT_LAYOUT = 2;

export default function PanoCompare({ imageOptions, panaromaTitle = "", initialOptionIdx = 0, initialView, onClose }) {
  const [layout, setLayout] = useState(DEFAULT_LAYOUT);
  const slotCount = LAYOUT_SLOT_COUNT[layout];
  // Số ô thực sự có option (layout 4 nhưng chỉ 3 option -> ô thứ 4 để trống)
  const activeCount = Math.min(slotCount, imageOptions.length);
  const canShowFour = imageOptions.length >= 3;
  const [slotOptions, setSlotOptions] = useState(() =>
    normalizeSlots(
      buildInitialSlots(imageOptions.length, initialOptionIdx),
      imageOptions.length
    )
  );

  // Giữ instance PSV của từng ô để đồng bộ xoay/zoom
  const viewersRef = useRef([]);
  // Cờ chặn vòng lặp sự kiện khi ta chủ động set vị trí cho các ô còn lại
  const syncingRef = useRef(false);
  // Vị trí/zoom hiện tại dùng chung; màn hình đầu tiên là mốc ban đầu
  const viewRef = useRef({
    yaw: initialView?.yaw ?? 0,
    pitch: initialView?.pitch ?? 0,
    zoom: initialView?.zoom ?? 50,
  });
  // Số slot hiện tại đọc trong callback đã đăng ký từ lần mount đầu
  const slotCountRef = useRef(slotCount);
  slotCountRef.current = slotCount;

  // Ô bị thu hẹp khi đổi layout -> bỏ tham chiếu instance cũ
  useEffect(() => {
    for (let slotIndex = slotCount; slotIndex < MAX_SLOT_COUNT; slotIndex++) {
      viewersRef.current[slotIndex] = null;
    }
  }, [slotCount]);

  // Phím Esc đóng tab so sánh
  useEffect(() => {
    const handleKeyDown = (event) => {
      if (event.key === "Escape") onClose();
    };
    window.addEventListener("keydown", handleKeyDown);
    return () => window.removeEventListener("keydown", handleKeyDown);
  }, [onClose]);

  // Áp vị trí/zoom dùng chung cho mọi ô trừ ô đang điều khiển
  const applyViewToOthers = (sourceSlot) => {
    syncingRef.current = true;
    try {
      const view = viewRef.current;
      for (let slotIndex = 0; slotIndex < slotCountRef.current; slotIndex++) {
        if (slotIndex === sourceSlot) continue;
        const viewer = viewersRef.current[slotIndex];
        if (!viewer) continue;
        try {
          viewer.rotate({ yaw: view.yaw, pitch: view.pitch });
          viewer.zoom(view.zoom);
        } catch {
          // Viewer đang load/unmount thì bỏ qua nhịp này
        }
      }
    } finally {
      syncingRef.current = false;
    }
  };

  const handlePositionChange = (slotIndex) => (pitch, yaw) => {
    if (syncingRef.current) return;
    viewRef.current = { ...viewRef.current, yaw, pitch };
    applyViewToOthers(slotIndex);
  };

  const handleZoomChange = (slotIndex) => (event) => {
    if (syncingRef.current) return;
    viewRef.current = { ...viewRef.current, zoom: event.zoomLevel };
    applyViewToOthers(slotIndex);
  };

  const handleReady = (slotIndex) => (viewer) => {
    viewersRef.current[slotIndex] = viewer;
    syncingRef.current = true;
    try {
      const view = viewRef.current;
      viewer.rotate({ yaw: view.yaw, pitch: view.pitch });
      viewer.zoom(view.zoom);
    } catch {
      // Bỏ qua nếu viewer chưa sẵn sàng
    } finally {
      syncingRef.current = false;
    }
  };

  // Đổi option cho 1 ô: cho phép chọn trùng option đã hiển thị ở ô khác
  const handleSelectOption = (slotIndex, optionIdx) => {
    setSlotOptions((previous) => {
      const next = [...previous];
      next[slotIndex] = optionIdx;
      return next;
    });
  };

  // Đổi layout: giữ nguyên option đã chọn của từng ô
  const handleLayoutChange = (value) => {
    setLayout(value);
    setSlotOptions((previous) => normalizeSlots(previous, imageOptions.length));
  };

  return (
    <div className="pano-compare">
      <div className="pano-compare-header">
        <span className="pano-compare-title">{panaromaTitle || "Compare options"}</span>
        <div className="pano-compare-layouts">
          {LAYOUTS.map((value) => {
            const isDisabled = value === 4 && !canShowFour;
            return (
              <button
                key={value}
                className={`pano-compare-layout-btn ${layout === value ? "active" : ""}`}
                onClick={() => handleLayoutChange(value)}
                title={isDisabled ? "Need at least 3 options" : `Split into ${value}`}
                disabled={isDisabled}
              >
                {value}
              </button>
            );
          })}
        </div>
        <button className="pano-compare-close" onClick={onClose} title="Close compare">
          ✕
        </button>
      </div>

      <div className={`pano-compare-grid pano-compare-grid--${slotCount}`}>
        {Array.from({ length: slotCount }).map((_, slotIndex) => {
          // Layout 4 nhưng chỉ có 3 option: ô thứ 4 để trống
          if (slotIndex >= activeCount) {
            return <div className="pano-compare-cell pano-compare-cell--empty" key={slotIndex} />;
          }
          const selectedOption = imageOptions[slotOptions[slotIndex]] || imageOptions[0];
          return (
            <div className="pano-compare-cell" key={slotIndex}>
              <div className="pano-compare-cell-bar">
                <select
                  className="pano-compare-select"
                  value={slotOptions[slotIndex]}
                  onChange={(event) => handleSelectOption(slotIndex, Number(event.target.value))}
                  title="Select option"
                >
                  {imageOptions.map((option, optionIdx) => (
                    <option key={option.id} value={optionIdx}>
                      {panaromaTitle ? `${panaromaTitle} - ${option.title}` : option.title}
                    </option>
                  ))}
                </select>
              </div>
              <div className="pano-compare-view">
                <ReactPhotoSphereViewer
                  src={selectedOption?.url || selectedOption?.thumbnail}
                  adapter={COMPARE_ADAPTER}
                  height="100%"
                  width="100%"
                  navbar={false}
                  onReady={handleReady(slotIndex)}
                  onPositionChange={handlePositionChange(slotIndex)}
                  onZoomChange={handleZoomChange(slotIndex)}
                  defaultYaw={radToDeg(viewRef.current.yaw)}
                  defaultPitch={radToDeg(viewRef.current.pitch)}
                  defaultZoomLvl={viewRef.current.zoom}
                  rendererParameters={{ antialias: true, powerPreference: "high-performance" }}
                />
              </div>
            </div>
          );
        })}
      </div>
    </div>
  );
}
